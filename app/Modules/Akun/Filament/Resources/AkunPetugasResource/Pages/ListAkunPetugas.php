<?php

namespace App\Modules\Akun\Filament\Resources\AkunPetugasResource\Pages;

use App\Modules\Akun\Filament\Resources\AkunPetugasResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListAkunPetugas extends ListRecords
{
    protected static string $resource = AkunPetugasResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()->label('Buat akun petugas')];
    }
}
