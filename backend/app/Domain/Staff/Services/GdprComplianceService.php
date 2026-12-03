<?php

namespace App\Domain\Staff\Services;

use App\Domain\Shared\Services\AuditService;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class GdprComplianceService
{
    public function __construct(private readonly AuditService $auditService) {}

    public function exportGuestData(User $user): array
    {
        $guest = $user->guestProfile()->with(['bookings.primaryFolio.items', 'bookings.primaryFolio.receipts', 'loyaltyAccount', 'reviews'])->first();

        $this->auditService->record('gdpr_export', $user, null, ['exported_at' => now()->toIso8601String()], 'GDPR/NDPR personal data export', $user->id);

        return [
            'exported_at' => now()->toIso8601String(),
            'account' => [
                'uuid' => $user->uuid,
                'name' => $user->name,
                'email' => $user->email,
                'phone' => $user->phone,
                'locale' => $user->locale,
                'currency' => $user->currency,
            ],
            'guest_profile' => $guest ? [
                'uuid' => $guest->uuid,
                'first_name' => $guest->first_name,
                'last_name' => $guest->last_name,
                'nationality' => $guest->nationality,
                'preferences' => $guest->preferences,
                'loyalty' => $guest->loyaltyAccount,
                'bookings' => $guest->bookings,
                'reviews' => $guest->reviews,
            ] : null,
        ];
    }

    public function anonymizeGuestAccount(User $user, string $reason = 'User GDPR/NDPR erasure request'): void
    {
        DB::transaction(function () use ($user, $reason) {
            $guest = $user->guestProfile;
            if ($guest) {
                $guest->update([
                    'first_name' => 'Redacted',
                    'last_name' => 'Guest',
                    'email' => "redacted+{$guest->uuid}@privacy.maisonaurelia.invalid",
                    'phone' => null,
                    'id_type' => null,
                    'id_number_encrypted' => null,
                    'id_document_path' => null,
                    'address' => null,
                    'preferences' => null,
                    'notes' => 'Anonymized per GDPR/NDPR erasure request',
                ]);
            }

            $user->tokens()->delete();
            $user->update([
                'name' => 'Redacted User',
                'email' => "redacted+{$user->uuid}@privacy.maisonaurelia.invalid",
                'phone' => null,
                'is_active' => false,
            ]);

            $this->auditService->record('gdpr_delete', $user, null, ['anonymized' => true], $reason, $user->id);
        });
    }
}
