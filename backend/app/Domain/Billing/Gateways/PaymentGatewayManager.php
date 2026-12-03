<?php

namespace App\Domain\Billing\Gateways;

use App\Domain\Billing\Contracts\PaymentGateway;
use InvalidArgumentException;

class PaymentGatewayManager
{
    public function driver(?string $name = null): PaymentGateway
    {
        $driver = $name ?? config('hotel.default_gateway', 'monnify');

        return match ($driver) {
            'monnify' => new MonnifyGateway,
            'paystack' => new PaystackGateway,
            'flutterwave' => new FlutterwaveGateway,
            default => throw new InvalidArgumentException("Unsupported payment gateway [{$driver}]."),
        };
    }
}
