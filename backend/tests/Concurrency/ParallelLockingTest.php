<?php

use App\Domain\Billing\Models\Folio;
use App\Domain\Billing\Models\Receipt;
use App\Domain\Reservations\Models\Room;
use App\Domain\Reservations\Models\RoomType;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;

it('allows only one of two truly parallel processes on MySQL to book the last remaining room', function () {
    if (DB::getDriverName() !== 'mysql') {
        $this->markTestSkipped('Real parallel InnoDB row locking test requires MySQL.');
    }

    Artisan::call('migrate:fresh', ['--seed' => true, '--force' => true]);

    $penthouse = RoomType::where('slug', 'aurelia-penthouse-residence')->firstOrFail();
    Room::where('room_type_id', $penthouse->id)
        ->where('number', '!=', '504')
        ->update(['status' => 'out_of_order']);

    $checkIn = now()->addDays(45)->toDateString();
    $checkOut = now()->addDays(47)->toDateString();

    $workerCode = <<<'PHP'
require dirname(__DIR__, 2).'/vendor/autoload.php';
$app = require dirname(__DIR__, 2).'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
$service = $app->make(App\Domain\Reservations\Services\BookingService::class);
$idx = $argv[1];
$rtId = (int) $argv[2];
$in = $argv[3];
$out = $argv[4];
try {
    $booking = $service->createBooking([
        'room_type_id' => $rtId,
        'check_in_date' => $in,
        'check_out_date' => $out,
        'adults' => 2,
        'guest' => ['first_name' => 'Concurrent', 'last_name' => "User{$idx}", 'email' => "concurrent{$idx}@example.com"],
    ]);
    echo "OK:{$booking->reference}\n";
    exit(0);
} catch (Throwable $e) {
    echo "FAIL:" . $e->getMessage() . "\n";
    exit(1);
}
PHP;

    $scriptPath = base_path('bootstrap/cache/concurrent_booking_worker.php');
    file_put_contents($scriptPath, "<?php\n{$workerCode}");

    try {
        $env = array_merge($_ENV, [
            'APP_ENV' => 'testing',
            'DB_CONNECTION' => 'mysql',
            'DB_HOST' => config('database.connections.mysql.host'),
            'DB_PORT' => (string) config('database.connections.mysql.port'),
            'DB_DATABASE' => config('database.connections.mysql.database'),
            'DB_USERNAME' => config('database.connections.mysql.username'),
            'DB_PASSWORD' => config('database.connections.mysql.password'),
        ]);

        $procs = [];
        $pipes = [];
        foreach ([1, 2] as $idx) {
            $cmd = ['php', $scriptPath, (string) $idx, (string) $penthouse->id, $checkIn, $checkOut];
            $procs[$idx] = proc_open($cmd, [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes[$idx], base_path(), $env);
        }

        $statuses = [];
        $outputs = [];
        foreach ([1, 2] as $idx) {
            $outputs[$idx] = stream_get_contents($pipes[$idx][1]).stream_get_contents($pipes[$idx][2]);
            fclose($pipes[$idx][1]);
            fclose($pipes[$idx][2]);
            $statuses[$idx] = proc_close($procs[$idx]);
        }

        $successCount = collect($statuses)->filter(fn ($code) => $code === 0)->count();
        expect($successCount)->toBe(1, 'Outputs: '.json_encode($outputs));
    } finally {
        @unlink($scriptPath);
        Artisan::call('migrate:fresh', ['--seed' => true, '--force' => true]);
    }
});

it('assigns strictly sequential gapless receipt numbers under concurrent parallel payments on MySQL', function () {
    if (DB::getDriverName() !== 'mysql') {
        $this->markTestSkipped('Real parallel receipt sequence test requires MySQL.');
    }

    Artisan::call('migrate:fresh', ['--seed' => true, '--force' => true]);

    $folio = Folio::where('balance', '>', 50000)->firstOrFail();
    $beforeCount = Receipt::count();

    $workerCode = <<<'PHP'
require dirname(__DIR__, 2).'/vendor/autoload.php';
$app = require dirname(__DIR__, 2).'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
$svc = $app->make(App\Domain\Billing\Services\PaymentService::class);
$folio = App\Domain\Billing\Models\Folio::findOrFail((int) $argv[1]);
$idx = $argv[2];
try {
    $res = $svc->initiatePayment($folio, [
        'method' => 'card_pos',
        'amount' => 5000,
        'idempotency_key' => 'CONC-REC-' . $idx . '-' . uniqid('', true),
        'pos_terminal_ref' => 'POS-CONC-' . $idx,
    ]);
    echo $res['payment']->receipt->receipt_number . "\n";
    exit(0);
} catch (Throwable $e) {
    fwrite(STDERR, $e->getMessage()."\n");
    exit(1);
}
PHP;

    $scriptPath = base_path('bootstrap/cache/concurrent_receipt_worker.php');
    file_put_contents($scriptPath, "<?php\n{$workerCode}");

    try {
        $env = array_merge($_ENV, [
            'APP_ENV' => 'testing',
            'DB_CONNECTION' => 'mysql',
            'DB_HOST' => config('database.connections.mysql.host'),
            'DB_PORT' => (string) config('database.connections.mysql.port'),
            'DB_DATABASE' => config('database.connections.mysql.database'),
            'DB_USERNAME' => config('database.connections.mysql.username'),
            'DB_PASSWORD' => config('database.connections.mysql.password'),
        ]);

        $procs = [];
        $pipes = [];
        foreach ([1, 2, 3, 4] as $idx) {
            $cmd = ['php', $scriptPath, (string) $folio->id, (string) $idx];
            $procs[$idx] = proc_open($cmd, [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes[$idx], base_path(), $env);
        }

        $numbers = [];
        foreach ([1, 2, 3, 4] as $idx) {
            $out = trim(stream_get_contents($pipes[$idx][1]));
            $err = trim(stream_get_contents($pipes[$idx][2]));
            fclose($pipes[$idx][1]);
            fclose($pipes[$idx][2]);
            $code = proc_close($procs[$idx]);
            expect($code)->toBe(0, "Worker {$idx} failed: {$err}");
            $numbers[] = $out;
        }

        sort($numbers);
        expect(array_unique($numbers))->toHaveCount(4, 'Numbers: '.json_encode($numbers));
        expect(Receipt::count())->toBe($beforeCount + 4);

        $seqs = array_map(fn ($num) => (int) substr($num, -5), $numbers);
        expect($seqs)->toBe([
            $seqs[0],
            $seqs[0] + 1,
            $seqs[0] + 2,
            $seqs[0] + 3,
        ]);
    } finally {
        @unlink($scriptPath);
    }
});
