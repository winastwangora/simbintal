<?php

namespace App\Modules\Wilayah\Filament\Support;

use Closure;
use DomainException;
use Filament\Actions\Action;
use Filament\Notifications\Notification;

/** Mengubah DomainException dari Action menjadi notifikasi dan menghentikan aksi modal tanpa error 500. */
final class AksiAman
{
    /**
     * @template T
     *
     * @param  Closure(): T  $jalankan
     * @return T
     */
    public static function bungkus(Action $aksi, Closure $jalankan): mixed
    {
        try {
            return $jalankan();
        } catch (DomainException $e) {
            Notification::make()->title('Tidak dapat disimpan')->body($e->getMessage())->danger()->send();
            $aksi->halt();

            throw $e; // halt() melempar Halt; ini pengaman bila perilakunya berubah.
        }
    }
}
