<?php

namespace App\Modules\Konten\Filament\Resources\MediaResource\Pages;

use App\Modules\Konten\Filament\Resources\MediaResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListMedia extends ListRecords
{
    protected static string $resource = MediaResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()->label('Unggah gambar')];
    }
}
