<?php

namespace App\Modules\Konten\Filament\Resources\MediaResource\Pages;

use App\Modules\Konten\Filament\Resources\MediaResource;
use Filament\Resources\Pages\EditRecord;

class EditMedia extends EditRecord
{
    protected static string $resource = MediaResource::class;

    protected function getHeaderActions(): array
    {
        return [MediaResource::aksiHapus()];
    }
}
