<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('konten:terbitkan-terjadwal')->everyMinute()->withoutOverlapping();
Schedule::command('otp:bersihkan')->hourly();
Schedule::command('pengingat:verifikasi-akun')->dailyAt('08:00')->timezone('Asia/Jakarta');
Schedule::command('usulan:tutup-pemilihan-desa')->hourly();
