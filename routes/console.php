<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('konten:terbitkan-terjadwal')->everyMinute()->withoutOverlapping();
Schedule::command('otp:bersihkan')->hourly();
Schedule::command('akun:bersihkan-ktp-sementara')->hourly();
Schedule::command('pengingat:verifikasi-akun')->dailyAt('08:00')->timezone('Asia/Jakarta');
Schedule::command('akun:tinjauan-akses')->monthlyOn(1, '07:00')->timezone('Asia/Jakarta');
Schedule::command('usulan:tutup-pemilihan-desa')->hourly();
Schedule::command('usulan:tutup-draf-akhir-tahun')->dailyAt('00:10')->timezone('Asia/Jakarta');
Schedule::command('jadwal:umumkan-periode')->everyFifteenMinutes();

// Retensi (rancangan Basis Data): notifikasi 12 bulan, failed_jobs 30 hari, token reset dan token API kedaluwarsa.
Schedule::command('notifikasi:bersihkan')->dailyAt('03:30')->timezone('Asia/Jakarta');
Schedule::command('queue:prune-failed', ['--hours' => config('simbintal.retensi.failed_jobs_jam')])->dailyAt('03:40')->timezone('Asia/Jakarta');
Schedule::command('auth:clear-resets')->dailyAt('03:45')->timezone('Asia/Jakarta');
Schedule::command('sanctum:prune-expired', ['--hours' => 24])->dailyAt('03:50')->timezone('Asia/Jakarta');

// E13: cadangan harian terenkripsi, retensi 30 hari, uji pemulihan mingguan.
Schedule::command('cadangan:buat')->dailyAt('02:00')->timezone('Asia/Jakarta')->withoutOverlapping();
Schedule::command('cadangan:bersihkan')->dailyAt('03:00')->timezone('Asia/Jakarta');
Schedule::command('cadangan:uji')->weeklyOn(0, '04:00')->timezone('Asia/Jakarta');
