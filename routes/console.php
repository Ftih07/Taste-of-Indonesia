<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('orders:expire-unpaid')->hourly()->withoutOverlapping();
Schedule::command('orders:expire-unaccepted')->everyFifteenMinutes()->withoutOverlapping();
