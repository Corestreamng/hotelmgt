<?php

namespace App\Domain\Housekeeping\Services;

use App\Domain\Billing\Services\FolioService;
use App\Domain\Housekeeping\Models\HousekeepingTask;
use App\Domain\Reservations\Models\Booking;
use App\Domain\Reservations\Models\Room;
use App\Domain\Shared\Services\AuditService;
use App\Domain\Shared\Services\NotificationService;
use App\Events\RoomStatusUpdated;
use App\Events\ServiceQueueUpdated;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class HousekeepingService
{
    public function __construct(
        private readonly FolioService $folioService,
        private readonly AuditService $auditService,
        private readonly NotificationService $notifications
    ) {}

    public function createTask(array $data, ?User $actor = null): HousekeepingTask
    {
        return DB::transaction(function () use ($data, $actor) {
            $task = HousekeepingTask::create([
                'room_id' => $data['room_id'],
                'booking_id' => $data['booking_id'] ?? null,
                'task_type' => $data['task_type'] ?? 'guest_request',
                'priority' => $data['priority'] ?? 'normal',
                'status' => 'pending',
                'assigned_to_user_id' => $data['assigned_to_user_id'] ?? null,
                'checklist' => $data['checklist'] ?? [
                    ['item' => 'Complete guest request or room refresh', 'done' => false],
                ],
                'linen_notes' => $data['linen_notes'] ?? null,
                'due_at' => now()->addMinutes(30),
            ]);

            event(new ServiceQueueUpdated('housekeeping', $task->uuid, $task->status, $task->booking_id));
            $this->notifications->notifyRole(
                'housekeeping',
                'housekeeping',
                'New Housekeeping Task',
                "Room {$task->room->number} ({$task->task_type}) requires attention.",
                '/staff/housekeeping'
            );

            $this->auditService->record('create', $task, null, ['room_id' => $task->room_id, 'task_type' => $task->task_type], 'Housekeeping task created', $actor?->id);

            return $task->load(['room', 'assignee']);
        });
    }

    public function updateTask(HousekeepingTask $task, array $data, User $actor): HousekeepingTask
    {
        return DB::transaction(function () use ($task, $data, $actor) {
            $before = ['status' => $task->status];
            $updates = [];

            if (isset($data['assigned_to_user_id'])) {
                $updates['assigned_to_user_id'] = $data['assigned_to_user_id'];
            }
            if (isset($data['checklist'])) {
                $updates['checklist'] = $data['checklist'];
            }
            if (isset($data['linen_notes'])) {
                $updates['linen_notes'] = $data['linen_notes'];
            }
            if (isset($data['lost_and_found_notes'])) {
                $updates['lost_and_found_notes'] = $data['lost_and_found_notes'];
            }
            if (isset($data['minibar_restock'])) {
                $updates['minibar_restock'] = $data['minibar_restock'];
                $this->postMinibarChargesIfAny($task, $data['minibar_restock'], $actor);
            }

            if (isset($data['status'])) {
                $updates['status'] = $data['status'];
                if ($data['status'] === 'in_progress' && ! $task->started_at) {
                    $updates['started_at'] = now();
                } elseif ($data['status'] === 'completed') {
                    $updates['completed_at'] = now();
                    $task->room->update(['status' => 'clean']);
                    event(new RoomStatusUpdated($task->room));
                } elseif ($data['status'] === 'inspected') {
                    $updates['inspected_at'] = now();
                    $updates['inspected_by_user_id'] = $actor->id;
                    $task->room->update(['status' => 'inspected']);
                    event(new RoomStatusUpdated($task->room));
                }
            }

            $task->update($updates);
            event(new ServiceQueueUpdated('housekeeping', $task->uuid, $task->status, $task->booking_id));
            $this->auditService->record('update', $task, $before, ['status' => $task->status], 'Housekeeping task updated', $actor->id);

            return $task->fresh(['room', 'assignee', 'inspector']);
        });
    }

    public function updateRoomStatus(Room $room, string $status, User $actor): Room
    {
        $before = ['status' => $room->status];
        $room->update(['status' => $status]);
        event(new RoomStatusUpdated($room));
        $this->auditService->record('update', $room, $before, ['status' => $status], 'Room status updated', $actor->id);

        return $room->fresh();
    }

    private function postMinibarChargesIfAny(HousekeepingTask $task, array $items, User $actor): void
    {
        if (! $task->booking_id) {
            return;
        }
        $booking = Booking::with('primaryFolio')->find($task->booking_id);
        if (! $booking || ! $booking->primaryFolio) {
            return;
        }

        foreach ($items as $entry) {
            $qty = (int) ($entry['quantity'] ?? 0);
            $price = (float) ($entry['unit_price'] ?? 0);
            if ($qty > 0 && $price > 0) {
                $this->folioService->addCharge(
                    $booking->primaryFolio,
                    'minibar',
                    'Minibar consumption: '.($entry['name'] ?? 'Item'),
                    $qty,
                    $price,
                    $actor,
                    $task->id
                );
            }
        }
    }
}
