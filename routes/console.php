<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('konten:terbitkan-terjadwal')->everyMinute()->withoutOverlapping();
Schedule::command('otp:bersihkan')->hourly();
