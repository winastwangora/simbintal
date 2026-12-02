<?php

namespace App\Modules\Wilayah\Filament\Resources\DesaKelurahanResource\Pages;

use App\Modules\Wilayah\Filament\Resources\DesaKelurahanResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListDesaKelurahan extends ListRecords
{
    protected static string $resource = DesaKelurahanResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
