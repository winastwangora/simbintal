<?php

namespace App\Modules\Wilayah\Filament\Resources\KecamatanResource\Pages;

use App\Modules\Wilayah\Filament\Resources\KecamatanResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListKecamatan extends ListRecords
{
    protected static string $resource = KecamatanResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
