<?php

namespace App\Modules\Wilayah\Filament\Resources\NominalInsentifResource\Pages;

use App\Modules\Wilayah\Actions\AturNominal;
use App\Modules\Wilayah\Enums\ProgramInsentif;
use App\Modules\Wilayah\Filament\Resources\NominalInsentifResource;
use App\Modules\Wilayah\Filament\Support\AksiAman;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;
use Illuminate\Database\Eloquent\Model;

class ManageNominalInsentif extends ManageRecords
{
    protected static string $resource = NominalInsentifResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->using(fn (array $data, CreateAction $action): Model => AksiAman::bungkus($action, fn () => app(AturNominal::class)->jalankan(
                (int) $data['tahun_anggaran_id'], ProgramInsentif::from($data['program']), (int) $data['nominal'],
            ))),
        ];
    }
}
