<?php

use App\Services\ReservationService;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('reservas:expirar', function () {
    $previous = config('audit.console');
    config(['audit.console' => true]);
    try {
        app(ReservationService::class)->sweep();
    } finally {
        config(['audit.console' => $previous]);
    }
    $this->info('Reservas expiradas liberadas.');
})->purpose('Libera os números de reservas vencidas');
Schedule::command('reservas:expirar')->everyMinute()->withoutOverlapping();
Schedule::command('sanctum:prune-expired --hours=24')->daily()->withoutOverlapping();
