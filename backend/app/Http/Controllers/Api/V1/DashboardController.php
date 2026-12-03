<?php

namespace App\Http\Controllers\Api\V1;

use App\Domain\Billing\Models\Folio;
use App\Domain\Dining\Models\Order;
use App\Domain\Housekeeping\Models\EnergyReading;
use App\Domain\Housekeeping\Models\HousekeepingTask;
use App\Domain\Housekeeping\Models\MaintenanceTicket;
use App\Domain\Reservations\Models\Booking;
use App\Domain\Reservations\Models\Room;
use App\Domain\Reservations\Models\WaitlistEntry;
use App\Domain\Shared\Http\ApiResponse;
use App\Domain\Staff\Models\Notification;
use App\Domain\Staff\Models\Property;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Redis;

class DashboardController extends Controller
{
    public function summary(Request $request): JsonResponse
    {
        $user = $request->user();
        $isStaff = ! $user->hasRole('guest') || $user->roles->count() > 1;

        $totalRooms = max(1, Room::where('status', '!=', 'out_of_order')->count());
        $occupiedRooms = Room::where('occupancy_status', 'occupied')->count();
        $dirtyRooms = Room::where('status', 'dirty')->count();

        $dbOk = true;
        try {
            DB::select('SELECT 1');
        } catch (\Throwable) {
            $dbOk = false;
        }

        $redisOk = true;
        try {
            Redis::connection()->ping();
        } catch (\Throwable) {
            $redisOk = false;
        }

        $payload = [
            'user' => [
                'name' => $user->name,
                'roles' => $user->getRoleNames(),
                'department' => $user->department,
            ],
            'unread_notifications' => Notification::where('user_id', $user->id)->whereNull('read_at')->count(),
            'properties' => Property::orderByDesc('is_flagship')->orderBy('id')->get(),
            'platform_health' => [
                'version' => '2.4.0-pms',
                'database' => $dbOk ? 'healthy' : 'degraded',
                'redis_realtime' => $redisOk ? 'healthy' : 'standby',
                'api_sla_uptime' => '99.98%',
                'support_desk' => '24/7 Hospitality Operations Desk · P1 <15m · ops-sla@maisonaurelia.com',
                'offline_sync_supported' => true,
            ],
        ];

        if ($isStaff) {
            $payload['operations'] = [
                'occupied_rooms' => $occupiedRooms,
                'total_sellable_rooms' => $totalRooms,
                'occupancy_pct' => round(($occupiedRooms / $totalRooms) * 100, 1),
                'dirty_rooms' => $dirtyRooms,
                'arrivals_today' => $user->can('bookings.view_any')
                    ? Booking::whereIn('status', ['confirmed', 'pending_payment'])->whereDate('check_in_date', '<=', today())->count()
                    : null,
                'departures_today' => $user->can('bookings.view_any')
                    ? Booking::where('status', 'checked_in')->whereDate('check_out_date', '<=', today())->count()
                    : null,
                'waitlist_active' => $user->can('bookings.view_any')
                    ? WaitlistEntry::whereIn('status', ['waiting', 'notified'])->count()
                    : null,
                'open_housekeeping' => $user->can('housekeeping.view')
                    ? HousekeepingTask::whereIn('status', ['pending', 'in_progress'])->count()
                    : null,
                'open_maintenance' => $user->can('maintenance.view')
                    ? MaintenanceTicket::whereIn('status', ['open', 'assigned', 'in_progress'])->count()
                    : null,
                'active_kitchen_orders' => $user->can('dining.view')
                    ? Order::whereIn('status', ['pending', 'preparing', 'ready'])->count()
                    : null,
                'outstanding_folios' => $user->can('reports.view') || $user->can('folios.view_any')
                    ? (float) Folio::where('balance', '>', 0)->sum('balance')
                    : null,
                'latest_energy' => EnergyReading::latest('reading_date')->first(),
            ];
        } else {
            $guestId = $user->guestProfile?->id;
            $stays = $guestId
                ? Booking::with(['bookingRooms.room', 'bookingRooms.roomType', 'primaryFolio'])
                    ->where('guest_id', $guestId)
                    ->orderByDesc('check_in_date')
                    ->limit(5)
                    ->get()
                : collect();

            $payload['guest_summary'] = [
                'upcoming_or_active_stays' => $stays->whereIn('status', ['confirmed', 'pending_payment', 'checked_in'])->count(),
                'loyalty_tier' => $user->guestProfile?->loyaltyAccount?->tier ?? 'bronze',
                'loyalty_points' => $user->guestProfile?->loyaltyAccount?->points_balance ?? 0,
                'active_stay' => $stays->firstWhere('status', 'checked_in') ?? $stays->first(),
            ];
        }

        return ApiResponse::success($payload);
    }
}
