<?php

use App\Actions\ChangeElectionStatus;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('elections:sync-status', function (ChangeElectionStatus $status) {
    $this->info($status->sync().' election(s) updated.');
})->purpose('Open scheduled elections and close finished ones');

Schedule::command('elections:sync-status')->everyMinute()->withoutOverlapping();
