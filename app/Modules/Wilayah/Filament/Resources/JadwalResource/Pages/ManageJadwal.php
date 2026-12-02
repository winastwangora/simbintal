<?php

namespace App\Modules\Wilayah\Filament\Resources\JadwalResource\Pages;

use App\Modules\Wilayah\Actions\AturJadwal;
use App\Modules\Wilayah\Enums\ProgramInsentif;
use App\Modules\Wilayah\Enums\TahapJadwal;
use App\Modules\Wilayah\Filament\Resources\JadwalResource;
use App\Modules\Wilayah\Filament\Support\AksiAman;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

class ManageJadwal extends ManageRecords
{
    protected static string $resource = JadwalResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->using(fn (array $data, CreateAction $action): Model => AksiAman::bungkus($action, fn () => app(AturJadwal::class)->jalankan(
                (int) $data['tahun_anggaran_id'], ProgramInsentif::from($data['program']), TahapJadwal::from($data['tahap']),
                Carbon::parse($data['mulai']), Carbon::parse($data['selesai']),
            ))),
        ];
    }
}
