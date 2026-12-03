<?php

namespace App\Http\Controllers\Api\V1;

use App\Domain\Billing\Models\CompetitorRate;
use App\Domain\Billing\Models\DepartmentBudget;
use App\Domain\Billing\Models\NightAudit;
use App\Domain\Billing\Services\NightAuditService;
use App\Domain\Billing\Services\ReportExportService;
use App\Domain\Reservations\Models\Review;
use App\Domain\Shared\Http\ApiResponse;
use App\Domain\Shared\Services\AuditService;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class ManagementController extends Controller
{
    public function __construct(
        private readonly ReportExportService $reports,
        private readonly NightAuditService $nightAuditService,
        private readonly AuditService $auditService
    ) {}

    public function dashboard(Request $request): JsonResponse
    {
        if (! $request->user()->can('reports.view')) {
            abort(403);
        }

        $from = $request->input('from', now()->subDays(30)->toDateString());
        $to = $request->input('to', now()->toDateString());
        $auditDate = $request->input('audit_date', now()->toDateString());

        $metrics = $this->reports->managementDashboardMetrics($from, $to, $auditDate);
        $metrics['night_audits'] = NightAudit::with('closedBy:id,name')->orderByDesc('audit_date')->limit(14)->get();

        return ApiResponse::success($metrics);
    }

    public function runNightAudit(Request $request): JsonResponse
    {
        if (! $request->user()->can('night_audit.run')) {
            abort(403);
        }

        $validated = $request->validate([
            'audit_date' => ['required', 'date'],
            'gateway_settled_total' => ['required', 'numeric', 'min:0'],
            'pos_settled_total' => ['required', 'numeric', 'min:0'],
            'transfer_settled_total' => ['required', 'numeric', 'min:0'],
        ]);

        $audit = $this->nightAuditService->runClose(
            $validated['audit_date'],
            (float) $validated['gateway_settled_total'],
            (float) $validated['pos_settled_total'],
            (float) $validated['transfer_settled_total'],
            $request->user()
        );

        return ApiResponse::success($audit, 'Night audit close recorded.');
    }

    public function exportCsv(Request $request): Response
    {
        if (! $request->user()->can('reports.export')) {
            abort(403);
        }
        $from = $request->input('from', now()->subDays(30)->toDateString());
        $to = $request->input('to', now()->toDateString());
        $csv = $this->reports->exportCsv($this->reports->managementDashboardMetrics($from, $to));

        return response($csv, 200, [
            'Content-Type' => 'text/csv; charset=utf-8',
            'Content-Disposition' => "attachment; filename=\"aurelia-report-{$from}-{$to}.csv\"",
        ]);
    }

    public function exportPdf(Request $request): Response
    {
        if (! $request->user()->can('reports.export')) {
            abort(403);
        }
        $from = $request->input('from', now()->subDays(30)->toDateString());
        $to = $request->input('to', now()->toDateString());
        $reportType = $request->input('report_type', 'all');
        $pdf = $this->reports->exportPdf($this->reports->managementDashboardMetrics($from, $to), $from, $to, $reportType);

        return response($pdf, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => "attachment; filename=\"aurelia-{$reportType}-report-{$from}-{$to}.pdf\"",
        ]);
    }

    public function exportExcel(Request $request): Response
    {
        if (! $request->user()->can('reports.export')) {
            abort(403);
        }
        $from = $request->input('from', now()->subDays(30)->toDateString());
        $to = $request->input('to', now()->toDateString());
        $reportType = $request->input('report_type', 'all');
        $xlsx = $this->reports->exportExcel($this->reports->managementDashboardMetrics($from, $to), $from, $to, $reportType);

        return response($xlsx, 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => "attachment; filename=\"aurelia-{$reportType}-report-{$from}-{$to}.xlsx\"",
        ]);
    }

    public function moderateReview(string $uuid, Request $request): JsonResponse
    {
        if (! $request->user()->can('reports.view') && ! $request->user()->can('bookings.manage')) {
            abort(403);
        }

        $review = Review::where('uuid', $uuid)->firstOrFail();
        $before = $review->only(['is_published', 'staff_response']);
        $validated = $request->validate([
            'is_published' => ['sometimes', 'boolean'],
            'staff_response' => ['sometimes', 'nullable', 'string', 'max:1500'],
        ]);

        $review->update($validated);
        $this->auditService->record(
            'update',
            $review,
            $before,
            $review->only(['is_published', 'staff_response']),
            'Guest review moderated',
            $request->user()->id
        );

        return ApiResponse::success($review->fresh(['guest:id,first_name,last_name', 'booking:id,reference']), 'Review moderation saved.');
    }

    public function storeCompetitorRate(Request $request): JsonResponse
    {
        if (! $request->user()->can('reports.view') && ! $request->user()->can('admin.rates')) {
            abort(403);
        }

        $validated = $request->validate([
            'competitor_name' => ['required', 'string', 'max:140'],
            'room_category_label' => ['required', 'string', 'max:120'],
            'our_rate' => ['required', 'numeric', 'min:10000'],
            'competitor_rate' => ['required', 'numeric', 'min:10000'],
            'source' => ['nullable', 'string', 'max:80'],
        ]);

        $row = CompetitorRate::create([
            ...$validated,
            'observed_date' => now()->toDateString(),
            'source' => $validated['source'] ?? 'OTA Rate Shopper',
        ]);

        return ApiResponse::success($row, 'Competitor rate observation logged.', 201);
    }

    public function storeBudget(Request $request): JsonResponse
    {
        if (! $request->user()->can('reports.view')) {
            abort(403);
        }

        $validated = $request->validate([
            'department' => ['required', 'string', 'max:80'],
            'source_type_group' => ['required', 'in:room,fnb,spa'],
            'budgeted_revenue' => ['required', 'numeric', 'min:0'],
            'budgeted_expense' => ['required', 'numeric', 'min:0'],
        ]);

        $budget = DepartmentBudget::updateOrCreate(
            ['source_type_group' => $validated['source_type_group'], 'period_month' => now()->format('Y-m')],
            ['department' => $validated['department'], 'budgeted_revenue' => $validated['budgeted_revenue'], 'budgeted_expense' => $validated['budgeted_expense']]
        );

        return ApiResponse::success($budget, 'Department budget updated.');
    }

    public function customReport(Request $request): JsonResponse|Response
    {
        if (! $request->user()->can('reports.export') && ! $request->user()->can('reports.view')) {
            abort(403);
        }

        $from = $request->input('from', now()->subDays(30)->toDateString());
        $to = $request->input('to', now()->toDateString());
        $format = $request->input('format', 'json');
        $rawSources = trim((string) $request->input('sources', ''));
        $sourceTypes = $rawSources !== '' ? array_values(array_filter(array_map('trim', explode(',', $rawSources)))) : [];

        $result = $this->reports->buildCustomReport($from, $to, $sourceTypes, $format);

        if ($format === 'xlsx') {
            return response((string) $result, 200, [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                'Content-Disposition' => "attachment; filename=\"aurelia-custom-report-{$from}-{$to}.xlsx\"",
            ]);
        }

        if ($format === 'csv') {
            return response((string) $result, 200, [
                'Content-Type' => 'text/csv; charset=utf-8',
                'Content-Disposition' => "attachment; filename=\"aurelia-custom-report-{$from}-{$to}.csv\"",
            ]);
        }

        return ApiResponse::success($result);
    }

    public function exportAccounting(Request $request): Response
    {
        if (! $request->user()->can('reports.export')) {
            abort(403);
        }

        $system = $request->input('system', 'xero');
        $from = $request->input('from', now()->subDays(30)->toDateString());
        $to = $request->input('to', now()->toDateString());
        $csv = $this->reports->accountingJournalCsv($system, $from, $to);

        return response($csv, 200, [
            'Content-Type' => 'text/csv; charset=utf-8',
            'Content-Disposition' => "attachment; filename=\"aurelia-gl-{$system}-{$from}-{$to}.csv\"",
        ]);
    }
}
