<?php

use App\Models\User;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Used by the container start script: seeds a fresh database once, and is a no-op afterwards
Artisan::command('app:seed-if-empty', function () {
    if (User::exists()) {
        $this->info('Database already has users; skipping seed.');

        return;
    }

    $this->call('db:seed', ['--force' => true]);
})->purpose('Seed the database only when it has no users yet');
