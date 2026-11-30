<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;
use App\Services\ContractActivationService;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('contracts:activate-scheduled', function (ContractActivationService $activation): void {
    $updated = $activation->synchronizeAll();
    $this->info("Status diperbarui untuk {$updated} kontrak.");
})->purpose('Activate approved contracts when their start date arrives');

Schedule::command('contracts:activate-scheduled')
    ->everyMinute()
    ->timezone('Asia/Jakarta')
    ->withoutOverlapping();
