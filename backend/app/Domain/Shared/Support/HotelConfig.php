<?php

namespace App\Domain\Shared\Support;

use App\Domain\Staff\Models\Setting;
use Illuminate\Support\Facades\Schema;

class HotelConfig
{
    public static function propertyName(): string
    {
        return (string) self::settingValue('hotel.name', config('hotel.property.name', 'Maison Aurelia'));
    }

    public static function taxRate(): float
    {
        $pct = self::settingValue('hotel.tax_rate', null);
        if (is_numeric($pct)) {
            return round(((float) $pct) / 100, 4);
        }

        return (float) config('hotel.tax_rate', 0.075);
    }

    public static function serviceChargeRate(): float
    {
        $pct = self::settingValue('hotel.service_charge_rate', null);
        if (is_numeric($pct)) {
            return round(((float) $pct) / 100, 4);
        }

        return (float) config('hotel.service_charge_rate', 0.10);
    }

    public static function maskSecret(?string $value): string
    {
        if (! $value || strlen($value) < 6) {
            return $value ? '••••' : 'Not configured';
        }

        return str_repeat('•', max(4, strlen($value) - 4)).substr($value, -4);
    }

    private static function settingValue(string $key, mixed $default): mixed
    {
        try {
            if (! Schema::hasTable('settings')) {
                return $default;
            }
            $row = Setting::where('key', $key)->first();

            return $row?->value['value'] ?? $default;
        } catch (\Throwable) {
            return $default;
        }
    }
}
