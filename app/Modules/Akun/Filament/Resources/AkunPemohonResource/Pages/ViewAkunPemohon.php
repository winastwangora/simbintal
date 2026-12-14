<?php

namespace App\Modules\Akun\Filament\Resources\AkunPemohonResource\Pages;

use App\Modules\Akun\Filament\Resources\AkunPemohonResource;
use Filament\Resources\Pages\ViewRecord;

class ViewAkunPemohon extends ViewRecord
{
    protected static string $resource = AkunPemohonResource::class;

    protected function getHeaderActions(): array
    {
        return [
            AkunPemohonResource::aksiKirimUlangOtp(),
            AkunPemohonResource::aksiUbahKontak(),
            AkunPemohonResource::aksiAturUlangSandi(),
            AkunPemohonResource::aksiCabutSesi(),
            AkunPemohonResource::aksiNonaktifkan(),
            AkunPemohonResource::aksiAktifkanKembali(),
            AkunPemohonResource::aksiHapusMenungguOtp(),
        ];
    }
}
