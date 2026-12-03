<?php

namespace App\Domain\Dining\Services;

use App\Domain\Billing\Services\FolioService;
use App\Domain\Dining\Models\Outlet;
use App\Domain\Dining\Models\ServicesBooking;
use App\Domain\Reservations\Models\Booking;
use App\Domain\Shared\Services\AuditService;
use App\Events\ServiceQueueUpdated;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class SpaEventsService
{
    public function __construct(
        private readonly FolioService $folioService,
        private readonly AuditService $auditService
    ) {}

    public function bookService(array $data, ?User $actor = null): ServicesBooking
    {
        $chargeMethod = $data['charge_method'] ?? 'room_folio';
        if (! in_array($chargeMethod, ['room_folio', 'card_online', 'bank_transfer'], true)) {
            throw ValidationException::withMessages(['charge_method' => ['Cash is not accepted.']]);
        }

        return DB::transaction(function () use ($data, $actor, $chargeMethod) {
            $booking = ! empty($data['booking_id']) ? Booking::with('primaryFolio')->find($data['booking_id']) : null;
            $outlet = ! empty($data['outlet_id'])
                ? Outlet::find($data['outlet_id'])
                : Outlet::where('type', $data['category'] === 'spa' ? 'spa' : 'events')->first();

            $serviceBooking = ServicesBooking::create([
                'reference' => 'SRV-'.now()->format('Ymd').'-'.strtoupper(Str::random(4)),
                'outlet_id' => $outlet?->id,
                'booking_id' => $booking?->id,
                'folio_id' => $booking?->primaryFolio?->id,
                'guest_id' => $booking?->guest_id ?? $data['guest_id'] ?? null,
                'service_name' => $data['service_name'],
                'category' => $data['category'],
                'therapist_or_resource' => $data['therapist_or_resource'] ?? ($data['category'] === 'spa' ? 'Soraia Mendes' : 'Aurelia Ballroom'),
                'scheduled_date' => $data['scheduled_date'],
                'start_time' => $data['start_time'],
                'end_time' => $data['end_time'],
                'participants' => (int) ($data['participants'] ?? 1),
                'setup_style' => $data['setup_style'] ?? null,
                'av_requirements' => $data['av_requirements'] ?? null,
                'catering_menu' => $data['catering_menu'] ?? null,
                'status' => 'confirmed',
                'price' => (float) $data['price'],
                'deposit_amount' => (float) ($data['deposit_amount'] ?? 0),
                'charge_method' => $chargeMethod,
                'notes' => $data['notes'] ?? null,
                'beo_notes' => $data['beo_notes'] ?? null,
            ]);

            if ($booking?->primaryFolio) {
                $sourceType = $data['category'] === 'spa' ? 'spa' : ($data['category'] === 'airport_pickup' ? 'airport_pickup' : 'event');
                $this->folioService->addCharge(
                    $booking->primaryFolio,
                    $sourceType,
                    "{$serviceBooking->service_name} ({$serviceBooking->scheduled_date->format('d M')})",
                    1,
                    (float) $serviceBooking->price,
                    $actor,
                    $serviceBooking->id
                );
            }

            event(new ServiceQueueUpdated('services', $serviceBooking->uuid, $serviceBooking->status, $booking?->id));
            $this->auditService->record('create', $serviceBooking, null, ['reference' => $serviceBooking->reference, 'service_name' => $serviceBooking->service_name], 'Service booking confirmed', $actor?->id);

            return $serviceBooking;
        });
    }
}
