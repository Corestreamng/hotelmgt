<?php

namespace App\Providers;

use App\Domain\Billing\Models\Folio;
use App\Domain\Billing\Models\Receipt;
use App\Domain\Dining\Models\Order;
use App\Domain\Housekeeping\Models\HousekeepingTask;
use App\Domain\Housekeeping\Models\MaintenanceTicket;
use App\Domain\Reservations\Models\Booking;
use App\Domain\Shared\Contracts\SmsGatewayInterface;
use App\Domain\Shared\Contracts\WhatsAppGatewayInterface;
use App\Domain\Shared\Services\ChannelManagerInterface;
use App\Domain\Shared\Services\SandboxChannelManagerAdapter;
use App\Domain\Shared\Services\Sms\LogSmsGateway;
use App\Domain\Shared\Services\Sms\LogWhatsAppGateway;
use App\Domain\Shared\Services\Sms\TermiiSmsGateway;
use App\Policies\BookingPolicy;
use App\Policies\FolioPolicy;
use App\Policies\HousekeepingTaskPolicy;
use App\Policies\MaintenanceTicketPolicy;
use App\Policies\OrderPolicy;
use App\Policies\ReceiptPolicy;
use Dedoc\Scramble\Scramble;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Routing\Route;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(ChannelManagerInterface::class, fn () => new SandboxChannelManagerAdapter('booking_com'));
        $this->app->bind(SmsGatewayInterface::class, function () {
            return match (config('hotel.sms.driver', 'log')) {
                'termii' => new TermiiSmsGateway,
                default => new LogSmsGateway,
            };
        });
        $this->app->bind(WhatsAppGatewayInterface::class, LogWhatsAppGateway::class);
    }

    public function boot(): void
    {
        Gate::policy(Booking::class, BookingPolicy::class);
        Gate::policy(Folio::class, FolioPolicy::class);
        Gate::policy(Receipt::class, ReceiptPolicy::class);
        Gate::policy(HousekeepingTask::class, HousekeepingTaskPolicy::class);
        Gate::policy(MaintenanceTicket::class, MaintenanceTicketPolicy::class);
        Gate::policy(Order::class, OrderPolicy::class);

        RateLimiter::for('api', function (Request $request) {
            return Limit::perMinute(120)->by($request->user()?->id ?: $request->ip());
        });

        RateLimiter::for('auth', function (Request $request) {
            return Limit::perMinute(20)->by($request->ip());
        });

        RateLimiter::for('payments', function (Request $request) {
            return Limit::perMinute(30)->by($request->user()?->id ?: $request->ip());
        });

        Scramble::configure()
            ->routes(function (Route $route) {
                return Str::startsWith($route->uri, 'api/v1');
            });
    }
}
