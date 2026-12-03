<?php

namespace App\Http\Controllers\Api\V1;

use App\Domain\Billing\Models\Folio;
use App\Domain\Dining\Models\MenuItem;
use App\Domain\Dining\Models\Outlet;
use App\Domain\Reservations\Models\Booking;
use App\Domain\Reservations\Models\Rate;
use App\Domain\Reservations\Models\RatePlan;
use App\Domain\Reservations\Models\Room;
use App\Domain\Reservations\Models\RoomType;
use App\Domain\Shared\Http\ApiResponse;
use App\Domain\Shared\Services\AuditService;
use App\Domain\Shared\Services\ChannelManagerInterface;
use App\Domain\Shared\Support\HotelConfig;
use App\Domain\Staff\Models\AuditLog;
use App\Domain\Staff\Models\Property;
use App\Domain\Staff\Models\Setting;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class AdminController extends Controller
{
    public function __construct(
        private readonly AuditService $auditService,
        private readonly ChannelManagerInterface $channelManager
    ) {}

    public function overview(Request $request): JsonResponse
    {
        $user = $request->user();
        if (! $user->can('admin.users') && ! $user->can('admin.rates') && ! $user->can('admin.settings')) {
            abort(403);
        }

        return ApiResponse::success([
            'users' => User::with('roles:id,name')->orderBy('name')->get(),
            'roles' => Role::with('permissions:id,name')->get(),
            'all_permissions' => Permission::orderBy('name')->pluck('name'),
            'room_types' => RoomType::withCount('rooms')->orderBy('sort_order')->get(),
            'rooms' => Room::with('roomType:id,name')->orderBy('number')->get(),
            'rate_plans' => RatePlan::orderBy('id')->get(),
            'seasonal_rates' => Rate::with(['roomType:id,name', 'ratePlan:id,code'])->orderByDesc('start_date')->limit(20)->get(),
            'outlets' => Outlet::with('menuItems')->get(),
            'settings' => Setting::orderBy('group')->get(),
            'masked_integrations' => $this->maskedIntegrations(),
            'audit_logs' => AuditLog::with('user:id,name,email')->orderByDesc('created_at')->limit(60)->get(),
            'backups' => $this->listBackupFiles(),
            'properties' => Property::orderByDesc('is_flagship')->orderBy('id')->get(),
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

    public function createMenuItem(Request $request): JsonResponse
    {
        if (! $request->user()->can('dining.manage_menus') && ! $request->user()->can('admin.settings')) {
            abort(403);
        }

        $validated = $request->validate([
            'outlet_id' => ['required', 'integer', 'exists:outlets,id'],
            'name' => ['required', 'string', 'max:140'],
            'category' => ['required', 'string', 'max:60'],
            'description' => ['nullable', 'string', 'max:400'],
            'price' => ['required', 'numeric', 'min:100'],
            'is_available' => ['nullable', 'boolean'],
        ]);

        $item = MenuItem::create([
            ...$validated,
            'is_available' => $validated['is_available'] ?? true,
            'sort_order' => MenuItem::where('outlet_id', $validated['outlet_id'])->count() + 1,
        ]);

        return ApiResponse::success($item, 'Menu item added.', 201);
    }

    public function createRatePlan(Request $request): JsonResponse
    {
        if (! $request->user()->can('admin.rates')) {
            abort(403);
        }

        $validated = $request->validate([
            'code' => ['required', 'string', 'max:32', 'unique:rate_plans,code'],
            'name' => ['required', 'string', 'max:120'],
            'type' => ['required', 'in:standard,seasonal,weekend,length_of_stay,promo,corporate'],
            'discount_percent' => ['required', 'numeric', 'min:0', 'max:80'],
            'multiplier' => ['nullable', 'numeric', 'min:0.2', 'max:5'],
            'min_nights' => ['required', 'integer', 'min:1'],
            'max_nights' => ['nullable', 'integer', 'min:1'],
            'promo_code' => ['nullable', 'string', 'max:40'],
            'weekend_only' => ['nullable', 'boolean'],
        ]);

        $plan = RatePlan::create([
            ...$validated,
            'code' => strtoupper($validated['code']),
            'multiplier' => $validated['multiplier'] ?? 1.0,
            'weekend_only' => (bool) ($validated['weekend_only'] ?? false),
            'is_active' => true,
        ]);
        $this->auditService->record('create', $plan, null, $plan->toArray(), 'Rate plan created', $request->user()->id);

        return ApiResponse::success($plan, 'Rate plan created.', 201);
    }

    public function createSeasonalRate(Request $request): JsonResponse
    {
        if (! $request->user()->can('admin.rates')) {
            abort(403);
        }

        $validated = $request->validate([
            'room_type_id' => ['required', 'integer', 'exists:room_types,id'],
            'rate_plan_id' => ['required', 'integer', 'exists:rate_plans,id'],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'price' => ['required', 'numeric', 'min:1000'],
            'min_stay' => ['required', 'integer', 'min:1'],
            'closed_to_arrival' => ['nullable', 'boolean'],
            'closed_to_departure' => ['nullable', 'boolean'],
        ]);

        $rate = Rate::create([
            ...$validated,
            'closed_to_arrival' => (bool) ($validated['closed_to_arrival'] ?? false),
            'closed_to_departure' => (bool) ($validated['closed_to_departure'] ?? false),
        ]);
        $this->auditService->record('create', $rate, null, $rate->toArray(), 'Seasonal/restriction rate saved', $request->user()->id);

        return ApiResponse::success($rate->load(['roomType:id,name', 'ratePlan:id,code']), 'Seasonal rate rule created.', 201);
    }

    public function updateRolePermissions(int $id, Request $request): JsonResponse
    {
        if (! $request->user()->can('admin.roles')) {
            abort(403);
        }

        $role = Role::with('permissions')->findOrFail($id);
        $validated = $request->validate([
            'permissions' => ['required', 'array'],
            'permissions.*' => ['string', 'exists:permissions,name'],
        ]);

        $before = $role->permissions->pluck('name')->values()->all();
        $role->syncPermissions($validated['permissions']);
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        $this->auditService->record('update', $role, ['permissions' => $before], ['permissions' => $validated['permissions']], "Role {$role->name} permissions updated", $request->user()->id);

        return ApiResponse::success($role->fresh('permissions'), 'Role permissions updated.');
    }

    public function updateIntegrationKeys(Request $request): JsonResponse
    {
        if (! $request->user()->can('admin.settings')) {
            abort(403);
        }

        $validated = $request->validate([
            'default_gateway' => ['sometimes', 'in:monnify,paystack,flutterwave'],
            'sms_driver' => ['sometimes', 'in:log,termii'],
            'monnify_public_key' => ['sometimes', 'nullable', 'string', 'max:120'],
            'paystack_public_key' => ['sometimes', 'nullable', 'string', 'max:120'],
            'flutterwave_public_key' => ['sometimes', 'nullable', 'string', 'max:120'],
            'termii_sender_id' => ['sometimes', 'nullable', 'string', 'max:40'],
            'channel_manager_property_id' => ['sometimes', 'nullable', 'string', 'max:80'],
        ]);

        $setting = Setting::firstOrCreate(
            ['key' => 'hotel.integration_keys'],
            ['group' => 'integrations', 'value' => [], 'is_public' => false]
        );
        $before = array_map(fn ($v) => is_string($v) ? HotelConfig::maskSecret($v) : $v, $setting->value ?? []);
        $nextValue = array_merge($setting->value ?? [], array_filter($validated, fn ($v) => $v !== null && $v !== ''));
        $setting->update(['value' => $nextValue, 'updated_by_user_id' => $request->user()->id]);
        $after = array_map(fn ($v) => is_string($v) ? HotelConfig::maskSecret($v) : $v, $nextValue);

        $this->auditService->record('update', $setting, $before, $after, 'Integration configuration updated (values masked)', $request->user()->id);

        return ApiResponse::success($this->maskedIntegrations(), 'Integration keys saved safely.');
    }

    public function auditLogs(Request $request): JsonResponse
    {
        if (! $request->user()->can('admin.audit_logs')) {
            abort(403);
        }

        $logs = AuditLog::with('user:id,name,email')
            ->when($request->filled('action'), fn ($q) => $q->where('action', $request->string('action')))
            ->when($request->filled('user_id'), fn ($q) => $q->where('user_id', $request->integer('user_id')))
            ->when($request->filled('from'), fn ($q) => $q->whereDate('created_at', '>=', $request->string('from')))
            ->when($request->filled('to'), fn ($q) => $q->whereDate('created_at', '<=', $request->string('to')))
            ->orderByDesc('created_at')
            ->limit(100)
            ->get();

        return ApiResponse::success($logs);
    }

    private function maskedIntegrations(): array
    {
        $stored = Setting::where('key', 'hotel.integration_keys')->value('value') ?? [];

        return [
            'default_gateway' => $stored['default_gateway'] ?? config('hotel.default_gateway', 'monnify'),
            'sms_driver' => $stored['sms_driver'] ?? config('hotel.sms.driver', 'log'),
            'monnify_api_key_masked' => HotelConfig::maskSecret($stored['monnify_public_key'] ?? (string) config('hotel.gateways.monnify.api_key')),
            'monnify_contract_masked' => HotelConfig::maskSecret((string) config('hotel.gateways.monnify.contract_code')),
            'paystack_key_masked' => HotelConfig::maskSecret($stored['paystack_public_key'] ?? (string) config('hotel.gateways.paystack.public_key')),
            'flutterwave_key_masked' => HotelConfig::maskSecret($stored['flutterwave_public_key'] ?? (string) config('hotel.gateways.flutterwave.public_key')),
            'termii_sender_id' => $stored['termii_sender_id'] ?? (string) config('hotel.sms.termii.sender_id'),
            'termii_api_key_masked' => HotelConfig::maskSecret((string) config('hotel.sms.termii.api_key')),
            'channel_manager_property_id' => $stored['channel_manager_property_id'] ?? 'AUR-IKOYI-01',
        ];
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

        $setting = Setting::firstOrCreate(
            ['key' => $validated['key']],
            ['group' => 'general', 'value' => $validated['value'], 'is_public' => true]
        );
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

    public function createProperty(Request $request): JsonResponse
    {
        if (! $request->user()->can('admin.settings')) {
            abort(403);
        }

        $validated = $request->validate([
            'code' => ['required', 'string', 'max:32', 'unique:properties,code'],
            'name' => ['required', 'string', 'max:160'],
            'city' => ['required', 'string', 'max:80'],
            'country' => ['nullable', 'string', 'max:80'],
            'currency' => ['nullable', 'string', 'max:8'],
            'rooms_count' => ['required', 'integer', 'min:1', 'max:500'],
            'status' => ['required', 'in:active,pre_opening,seasonal'],
            'address' => ['nullable', 'string', 'max:200'],
        ]);

        $prop = Property::create([
            ...$validated,
            'code' => strtoupper(trim($validated['code'])),
            'country' => $validated['country'] ?? 'Nigeria',
            'currency' => $validated['currency'] ?? 'NGN',
            'is_flagship' => false,
        ]);

        return ApiResponse::success($prop, 'Property registered in enterprise portfolio.', 201);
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
