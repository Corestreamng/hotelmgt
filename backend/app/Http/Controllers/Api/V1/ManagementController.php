<?php

namespace App\Http\Controllers\Api\V1;

use App\Domain\Billing\Models\NightAudit;
use App\Domain\Billing\Services\NightAuditService;
use App\Domain\Billing\Services\ReportExportService;
use App\Domain\Shared\Http\ApiResponse;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class ManagementController extends Controller
{
    public function __construct(
        private readonly ReportExportService $reports,
        private readonly NightAuditService $nightAuditService
    ) {}

    public function dashboard(Request $request): JsonResponse
    {
        if (! $request->user()->can('reports.view')) {
            abort(403);
        }

        $from = $request->input('from', now()->subDays(30)->toDateString());
        $to = $request->input('to', now()->toDateString());

        $metrics = $this->reports->managementDashboardMetrics($from, $to);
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
        $pdf = $this->reports->exportPdf($this->reports->managementDashboardMetrics($from, $to), $from, $to);

        return response($pdf, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => "attachment; filename=\"aurelia-executive-report-{$from}-{$to}.pdf\"",
        ]);
    }
}
