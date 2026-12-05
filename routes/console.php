<?php

use App\Support\CheckoutQueue;
use App\Support\VoucherCatalog;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('vouchers:deactivate-unavailable', function () {
    $this->info(VoucherCatalog::deactivateUnavailable().' voucher(s) deactivated.');
})->purpose('Deactivate expired and depleted vouchers');

Schedule::command('vouchers:deactivate-unavailable')->everyMinute();

Artisan::command('checkout:process-queue', function (): void {
    CheckoutQueue::processThrough(PHP_INT_MAX);
})->purpose('Process pending checkout requests in arrival order');

Schedule::command('checkout:process-queue')->everyMinute();
