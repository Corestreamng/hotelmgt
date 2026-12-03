<?php

namespace App\Http\Controllers\Api\V1;

use App\Domain\Billing\Models\Folio;
use App\Domain\Dining\Models\MenuItem;
use App\Domain\Dining\Models\Outlet;
use App\Domain\Reservations\Models\Booking;
use App\Domain\Reservations\Models\RatePlan;
use App\Domain\Reservations\Models\Room;
use App\Domain\Reservations\Models\RoomType;
use App\Domain\Shared\Http\ApiResponse;
use App\Domain\Shared\Services\AuditService;
use App\Domain\Shared\Services\ChannelManagerInterface;
use App\Domain\Staff\Models\AuditLog;
use App\Domain\Staff\Models\Setting;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Role;

class AdminController extends Controller
{
    public function __construct(
        private readonly AuditService $auditService,
        private readonly ChannelManagerInterface $channelManager
    ) {}

    public function overview(Request $request): JsonResponse
    {
        $user = $request->user();
        if (! $user->can('admin.users') && ! $user->can('admin.rates') && ! $user->can('admin.audit_logs')) {
            abort(403);
        }

        return ApiResponse::success([
            'users' => User::with('roles:id,name')->orderBy('name')->get(),
            'roles' => Role::with('permissions:id,name')->get(),
            'room_types' => RoomType::withCount('rooms')->orderBy('sort_order')->get(),
            'rooms' => Room::with('roomType:id,name')->orderBy('number')->get(),
            'rate_plans' => RatePlan::orderBy('id')->get(),
            'outlets' => Outlet::with('menuItems')->get(),
            'settings' => Setting::orderBy('group')->get(),
            'audit_logs' => AuditLog::with('user:id,name,email')->orderByDesc('created_at')->limit(60)->get(),
            'backups' => $this->listBackupFiles(),
        ]);
    }

    public function createUser(Request $request): JsonResponse
    {
        if (! $request->user()->can('admin.users')) {
            abort(403);
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:40'],
            'department' => ['nullable', 'string', 'max:60'],
            'role' => ['required', 'exists:roles,name'],
            'password' => ['required', 'string', 'min:8'],
        ]);

        $user = User::create([
            'name' => $validated['name'],
            'email' => strtolower($validated['email']),
            'phone' => $validated['phone'] ?? null,
            'department' => $validated['department'] ?? null,
            'password' => Hash::make($validated['password']),
            'email_verified_at' => now(),
        ]);
        $user->assignRole($validated['role']);

        $this->auditService->record('create', $user, null, ['email' => $user->email, 'role' => $validated['role']], 'Admin provisioned user', $request->user()->id);

        return ApiResponse::success($user->load('roles'), 'User created.', 201);
    }

    public function updateUserRole(string $uuid, Request $request): JsonResponse
    {
        if (! $request->user()->can('admin.roles')) {
            abort(403);
        }
        $target = User::where('uuid', $uuid)->firstOrFail();
        $validated = $request->validate([
            'role' => ['required', 'exists:roles,name'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        $before = ['roles' => $target->getRoleNames()->toArray(), 'is_active' => $target->is_active];
        if ($target->id === $request->user()->id && ($validated['is_active'] ?? true) === false) {
            return ApiResponse::error('You cannot suspend your own active administrator account.', 422);
        }
        $target->syncRoles([$validated['role']]);
        if (array_key_exists('is_active', $validated)) {
            $target->update(['is_active' => $validated['is_active']]);
        }

        $this->auditService->record('update', $target, $before, ['roles' => [$validated['role']], 'is_active' => $target->is_active], 'Role or status updated', $request->user()->id);

        return ApiResponse::success($target->fresh('roles'), 'User updated.');
    }

    public function updateRatePlan(string $uuid, Request $request): JsonResponse
    {
        if (! $request->user()->can('admin.rates')) {
            abort(403);
        }
        $plan = RatePlan::where('uuid', $uuid)->firstOrFail();
        $before = $plan->only(['discount_percent', 'multiplier', 'is_active', 'min_nights']);

        $validated = $request->validate([
            'name' => ['sometimes', 'string', 'max:120'],
            'discount_percent' => ['sometimes', 'numeric', 'min:0', 'max:80'],
            'multiplier' => ['sometimes', 'numeric', 'min:0.2', 'max:5'],
            'min_nights' => ['sometimes', 'integer', 'min:1'],
            'promo_code' => ['sometimes', 'nullable', 'string', 'max:40'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        $plan->update($validated);
        $this->auditService->record('update', $plan, $before, $plan->only(['discount_percent', 'multiplier', 'is_active', 'min_nights']), 'Rate plan modified', $request->user()->id);

        return ApiResponse::success($plan->fresh(), 'Rate plan updated.');
    }

    public function updateRoomTypeRate(string $uuid, Request $request): JsonResponse
    {
        if (! $request->user()->can('admin.rates')) {
            abort(403);
        }
        $rt = RoomType::where('uuid', $uuid)->firstOrFail();
        $before = ['base_rate' => $rt->base_rate];
        $validated = $request->validate(['base_rate' => ['required', 'numeric', 'min:1000']]);
        $rt->update($validated);

        $this->auditService->record('override', $rt, $before, ['base_rate' => $rt->base_rate], 'Room type base rate updated', $request->user()->id);

        return ApiResponse::success($rt->fresh(), 'Base rate updated.');
    }

    public function updateMenuItem(string $uuid, Request $request): JsonResponse
    {
        if (! $request->user()->can('dining.manage_menus') && ! $request->user()->can('admin.settings')) {
            abort(403);
        }
        $item = MenuItem::where('uuid', $uuid)->firstOrFail();
        $validated = $request->validate([
            'price' => ['sometimes', 'numeric', 'min:100'],
            'is_available' => ['sometimes', 'boolean'],
        ]);
        $item->update($validated);

        return ApiResponse::success($item->fresh(), 'Menu item updated.');
    }

    public function updateSetting(Request $request): JsonResponse
    {
        if (! $request->user()->can('admin.settings')) {
            abort(403);
        }
        $validated = $request->validate([
            'key' => ['required', 'string', 'max:100'],
            'value' => ['required', 'array'],
        ]);

        $setting = Setting::where('key', $validated['key'])->firstOrFail();
        $before = $setting->value;
        $setting->update(['value' => $validated['value'], 'updated_by_user_id' => $request->user()->id]);
        $this->auditService->record('update', $setting, $before, $validated['value'], "Setting {$setting->key} updated", $request->user()->id);

        return ApiResponse::success($setting->fresh(), 'Setting saved.');
    }

    public function triggerBackup(Request $request): JsonResponse
    {
        if (! $request->user()->can('admin.backups')) {
            abort(403);
        }

        $filename = 'backups/aurelia-snapshot-'.now()->format('Ymd-His').'.json';
        $snapshot = [
            'generated_at' => now()->toIso8601String(),
            'triggered_by' => $request->user()->email,
            'counts' => [
                'users' => User::count(),
                'room_types' => RoomType::count(),
                'rooms' => Room::count(),
                'bookings' => Booking::count(),
                'folios' => Folio::count(),
                'audit_logs' => AuditLog::count(),
            ],
        ];

        Storage::disk('local')->put($filename, json_encode($snapshot, JSON_PRETTY_PRINT));
        $this->auditService->record('create', 'DatabaseBackup', null, ['file' => $filename], 'Manual backup snapshot created', $request->user()->id);

        return ApiResponse::success(['file' => $filename, 'snapshot' => $snapshot], 'Backup snapshot saved.');
    }

    public function syncChannelManager(Request $request): JsonResponse
    {
        if (! $request->user()->can('admin.settings') && ! $request->user()->can('admin.rates')) {
            abort(403);
        }
        $roomType = RoomType::firstOrFail();
        $res = $this->channelManager->pushInventory(
            $roomType,
            now()->toDateString(),
            now()->addDays(30)->toDateString(),
            Room::where('room_type_id', $roomType->id)->where('status', '!=', 'out_of_order')->count()
        );

        return ApiResponse::success($res, 'Channel manager inventory synchronized.');
    }

    private function listBackupFiles(): array
    {
        if (! Storage::disk('local')->exists('backups')) {
            return [];
        }

        return collect(Storage::disk('local')->files('backups'))
            ->map(fn ($f) => [
                'name' => basename($f),
                'path' => $f,
                'size_bytes' => Storage::disk('local')->size($f),
                'modified_at' => date('c', Storage::disk('local')->lastModified($f)),
            ])
            ->sortByDesc('modified_at')
            ->values()
            ->all();
    }
}
