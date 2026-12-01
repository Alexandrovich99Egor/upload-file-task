<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('documents:delete-expired')->everyMinute()->withoutOverlapping();
Schedule::command('documents:publish-notifications')->everyMinute()->withoutOverlapping();
Schedule::command('documents:consume-notifications --timeout=55')->everyMinute()->runInBackground()->withoutOverlapping();
