<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;
use App\WhatsApp\Models\Connection;
use App\WhatsApp\Jobs\PollConnectionJob;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::call(function () {
    Connection::where('is_active', true)
        ->where('whatsapp_status', 'connected')
        ->get()
        ->each(function ($connection) {
            PollConnectionJob::dispatch($connection);
        });
})->everyTenSeconds();