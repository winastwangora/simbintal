<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('konten:terbitkan-terjadwal')->everyMinute()->withoutOverlapping();
