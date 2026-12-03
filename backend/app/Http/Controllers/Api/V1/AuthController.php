<?php

namespace App\Http\Controllers\Api\V1;

use App\Domain\Reservations\Models\Guest;
use App\Domain\Reservations\Models\LoyaltyAccount;
use App\Domain\Shared\Http\ApiResponse;
use App\Domain\Shared\Services\AuditService;
use App\Domain\Shared\Services\TotpService;
use App\Domain\Staff\Services\GdprComplianceService;
use App\Http\Controllers\Controller;
use App\Http\Requests\LoginRequest;
use App\Http\Requests\RegisterRequest;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    public function __construct(
        private readonly TotpService $totp,
        private readonly AuditService $auditService,
        private readonly GdprComplianceService $gdpr
    ) {}

    public function login(LoginRequest $request): JsonResponse
    {
        $user = User::where('email', strtolower($request->string('email')->toString()))->first();

        if (! $user || ! Hash::check($request->string('password')->toString(), $user->password)) {
            return ApiResponse::error('The provided credentials are incorrect.', 401);
        }

        if (! $user->is_active) {
            return ApiResponse::error('This account is deactivated. Contact an administrator.', 403);
        }

        if ($user->two_factor_enabled && $user->two_factor_secret) {
            $code = $request->input('totp_code');
            if (! $code) {
                return ApiResponse::error('Two-factor authentication code required.', 423, [], 'TWO_FACTOR_REQUIRED');
            }
            if (! $this->totp->verifyCode($user->two_factor_secret, $code)) {
                return ApiResponse::error('Invalid two-factor authentication code.', 422);
            }
        }

        $user->forceFill(['last_active_at' => now()])->saveQuietly();
        $token = $user->createToken('aurelia-portal')->plainTextToken;

        return ApiResponse::success([
            'token' => $token,
            'user' => $this->formatUser($user),
        ], 'Signed in successfully.');
    }

    public function register(RegisterRequest $request): JsonResponse
    {
        $names = explode(' ', trim($request->string('name')->toString()), 2);
        $user = User::create([
            'name' => $request->string('name')->toString(),
            'email' => strtolower($request->string('email')->toString()),
            'phone' => $request->input('phone'),
            'locale' => $request->input('locale', 'en'),
            'currency' => $request->input('currency', 'NGN'),
            'password' => Hash::make($request->string('password')->toString()),
            'last_active_at' => now(),
        ]);

        $user->assignRole('guest');

        $guest = Guest::where('email', $user->email)->first();
        if ($guest) {
            $guest->update(['user_id' => $user->id]);
        } else {
            $guest = Guest::create([
                'user_id' => $user->id,
                'first_name' => $names[0],
                'last_name' => $names[1] ?? '',
                'email' => $user->email,
                'phone' => $user->phone,
                'duplicate_group_hash' => hash('sha256', $user->email.'|'.preg_replace('/\D+/', '', (string) $user->phone)),
            ]);
            LoyaltyAccount::create([
                'guest_id' => $guest->id,
                'membership_number' => 'AUR-MEM-'.str_pad((string) $guest->id, 5, '0', STR_PAD_LEFT),
                'tier' => 'ivory',
                'points_balance' => 500,
                'lifetime_points' => 500,
                'last_activity_at' => now(),
            ]);
        }

        $token = $user->createToken('aurelia-portal')->plainTextToken;

        return ApiResponse::success([
            'token' => $token,
            'user' => $this->formatUser($user),
        ], 'Account created.', 201);
    }

    public function me(Request $request): JsonResponse
    {
        return ApiResponse::success($this->formatUser($request->user()));
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()?->delete();

        return ApiResponse::success(null, 'Signed out.');
    }

    public function updatePreferences(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'locale' => ['sometimes', 'in:en,fr,ar'],
            'currency' => ['sometimes', 'in:NGN,USD,EUR,GBP'],
            'phone' => ['sometimes', 'nullable', 'string', 'max:40'],
        ]);

        $user = $request->user();
        $user->update($validated);

        return ApiResponse::success($this->formatUser($user), 'Preferences updated.');
    }

    public function setupTwoFactor(Request $request): JsonResponse
    {
        $user = $request->user();
        $secret = $this->totp->generateSecret();
        $user->forceFill([
            'two_factor_secret' => $secret,
            'two_factor_enabled' => false,
        ])->save();

        return ApiResponse::success([
            'secret' => $secret,
            'provisioning_uri' => $this->totp->getProvisioningUri($user->email, $secret),
        ], 'Scan provisioning URI in your authenticator app and confirm with a 6-digit code.');
    }

    public function confirmTwoFactor(Request $request): JsonResponse
    {
        $request->validate(['code' => ['required', 'string', 'size:6']]);
        $user = $request->user();

        if (! $user->two_factor_secret || ! $this->totp->verifyCode($user->two_factor_secret, $request->string('code')->toString())) {
            return ApiResponse::error('Invalid verification code.', 422);
        }

        $user->forceFill([
            'two_factor_enabled' => true,
            'two_factor_confirmed_at' => now(),
        ])->save();

        $this->auditService->record('update', $user, ['two_factor_enabled' => false], ['two_factor_enabled' => true], 'Enabled 2FA', $user->id);

        return ApiResponse::success($this->formatUser($user), 'Two-factor authentication enabled.');
    }

    public function disableTwoFactor(Request $request): JsonResponse
    {
        $user = $request->user();
        $user->forceFill([
            'two_factor_enabled' => false,
            'two_factor_secret' => null,
            'two_factor_confirmed_at' => null,
        ])->save();

        return ApiResponse::success($this->formatUser($user), 'Two-factor authentication disabled.');
    }

    public function exportGdprData(Request $request): JsonResponse
    {
        return ApiResponse::success($this->gdpr->exportGuestData($request->user()));
    }

    public function deleteAccount(Request $request): JsonResponse
    {
        $request->validate(['reason' => ['nullable', 'string', 'max:255']]);
        $this->gdpr->anonymizeGuestAccount($request->user(), $request->input('reason', 'User requested GDPR/NDPR erasure'));

        return ApiResponse::success(null, 'Personal data anonymized and active tokens revoked.');
    }

    private function formatUser(User $user): array
    {
        $user->loadMissing('roles', 'guestProfile.loyaltyAccount');

        return [
            'id' => $user->id,
            'uuid' => $user->uuid,
            'name' => $user->name,
            'email' => $user->email,
            'phone' => $user->phone,
            'locale' => $user->locale,
            'currency' => $user->currency,
            'department' => $user->department,
            'avatar_key' => $user->avatar_key,
            'two_factor_enabled' => $user->two_factor_enabled,
            'roles' => $user->getRoleNames()->values(),
            'permissions' => $user->getAllPermissions()->pluck('name')->values(),
            'guest_profile' => $user->guestProfile,
        ];
    }
}
