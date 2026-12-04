<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Queued export artifacts are downloads, not records: keep them for a day so
// a slow user can still retry, then remove the files and their rows.
Schedule::command('exports:prune')->daily();
