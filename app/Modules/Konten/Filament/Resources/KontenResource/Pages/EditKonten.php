<?php

namespace App\Modules\Konten\Filament\Resources\KontenResource\Pages;

use App\Modules\Konten\Actions\SimpanKonten;
use App\Modules\Konten\Filament\Resources\KontenResource;
use App\Modules\Konten\Models\Konten;
use Filament\Actions\DeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;

class EditKonten extends EditRecord
{
    protected static string $resource = KontenResource::class;

    protected function getHeaderActions(): array
    {
        return [
            KontenResource::aksiPratinjau(),
            KontenResource::aksiAjukan(),
            KontenResource::aksiTerbitkan(),
            KontenResource::aksiTurunkan(),
            DeleteAction::make(),
            RestoreAction::make(),
        ];
    }

    /** @param  array<string, mixed>  $data */
    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        /** @var Konten $record */
        return app(SimpanKonten::class)->jalankan($data, $record, auth()->id());
    }
}
