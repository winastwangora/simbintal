<?php

namespace App\Modules\Wilayah\Filament\Resources\TahunAnggaranResource\Pages;

use App\Modules\Wilayah\Filament\Resources\TahunAnggaranResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListTahunAnggaran extends ListRecords
{
    protected static string $resource = TahunAnggaranResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
