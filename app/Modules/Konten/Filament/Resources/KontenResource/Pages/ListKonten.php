<?php

namespace App\Modules\Konten\Filament\Resources\KontenResource\Pages;

use App\Modules\Konten\Filament\Resources\KontenResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListKonten extends ListRecords
{
    protected static string $resource = KontenResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
