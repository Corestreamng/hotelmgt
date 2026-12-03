<?php

namespace App\Domain\Housekeeping\Services;

use App\Domain\Housekeeping\Models\MaintenanceTicket;
use App\Domain\Reservations\Models\Room;
use App\Domain\Shared\Services\AuditService;
use App\Domain\Shared\Services\NotificationService;
use App\Events\RoomStatusUpdated;
use App\Events\ServiceQueueUpdated;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class MaintenanceService
{
    public function __construct(
        private readonly AuditService $auditService,
        private readonly NotificationService $notifications
    ) {}

    public function createTicket(array $data, ?User $reporter = null): MaintenanceTicket
    {
        return DB::transaction(function () use ($data, $reporter) {
            $priority = $data['priority'] ?? 'medium';
            $slaHours = match ($priority) {
                'critical' => 1,
                'high' => 4,
                'medium' => 12,
                default => 24,
            };

            $room = ! empty($data['room_id']) ? Room::find($data['room_id']) : null;
            $blocksRoom = (bool) ($data['blocks_room'] ?? false);

            $ticket = MaintenanceTicket::create([
                'ticket_number' => 'MNT-'.now()->format('Ymd').'-'.strtoupper(Str::random(4)),
                'room_id' => $room?->id,
                'location_label' => $data['location_label'] ?? ($room ? "Room {$room->number}" : 'Public Area'),
                'reported_by_user_id' => $reporter?->id,
                'assigned_to_user_id' => $data['assigned_to_user_id'] ?? null,
                'title' => $data['title'],
                'description' => $data['description'],
                'category' => $data['category'] ?? 'other',
                'priority' => $priority,
                'status' => ! empty($data['assigned_to_user_id']) ? 'assigned' : 'open',
                'blocks_room' => $blocksRoom,
                'sla_due_at' => now()->addHours($slaHours),
                'photo_paths' => $data['photo_paths'] ?? [],
            ]);

            if ($room && $blocksRoom) {
                $room->update(['status' => 'out_of_order']);
                event(new RoomStatusUpdated($room));
            }

            event(new ServiceQueueUpdated('maintenance', $ticket->uuid, $ticket->status));
            $this->notifications->notifyRole(
                'maintenance',
                'maintenance',
                "Ticket {$ticket->ticket_number} ({$priority})",
                "{$ticket->location_label}: {$ticket->title}",
                '/staff/maintenance'
            );

            $this->auditService->record('create', $ticket, null, ['ticket_number' => $ticket->ticket_number, 'priority' => $priority], 'Maintenance fault reported', $reporter?->id);

            return $ticket->load(['room', 'reporter', 'assignee']);
        });
    }

    public function updateTicket(MaintenanceTicket $ticket, array $data, User $actor): MaintenanceTicket
    {
        return DB::transaction(function () use ($ticket, $data, $actor) {
            $before = ['status' => $ticket->status, 'blocks_room' => $ticket->blocks_room];

            $ticket->update([
                'status' => $data['status'] ?? $ticket->status,
                'priority' => $data['priority'] ?? $ticket->priority,
                'assigned_to_user_id' => $data['assigned_to_user_id'] ?? $ticket->assigned_to_user_id,
                'blocks_room' => $data['blocks_room'] ?? $ticket->blocks_room,
                'resolution_notes' => $data['resolution_notes'] ?? $ticket->resolution_notes,
                'resolved_at' => in_array($data['status'] ?? $ticket->status, ['resolved', 'closed'], true) ? ($ticket->resolved_at ?? now()) : null,
            ]);

            if ($ticket->room) {
                if ($ticket->blocks_room && ! in_array($ticket->status, ['resolved', 'closed'], true)) {
                    $ticket->room->update(['status' => 'out_of_order']);
                    event(new RoomStatusUpdated($ticket->room));
                } elseif (in_array($ticket->status, ['resolved', 'closed'], true) && $ticket->room->status === 'out_of_order') {
                    $ticket->room->update(['status' => 'dirty']);
                    event(new RoomStatusUpdated($ticket->room));
                }
            }

            event(new ServiceQueueUpdated('maintenance', $ticket->uuid, $ticket->status));
            $this->auditService->record('update', $ticket, $before, ['status' => $ticket->status], $data['resolution_notes'] ?? 'Ticket updated', $actor->id);

            return $ticket->fresh(['room', 'reporter', 'assignee']);
        });
    }
}
