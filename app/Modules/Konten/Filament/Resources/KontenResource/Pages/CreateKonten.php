<?php

namespace App\Modules\Konten\Filament\Resources\KontenResource\Pages;

use App\Modules\Konten\Actions\SimpanKonten;
use App\Modules\Konten\Filament\Resources\KontenResource;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreateKonten extends CreateRecord
{
    protected static string $resource = KontenResource::class;

    /** Penulisan lewat Action (sanitasi, slug unik, versi). */
    protected function handleRecordCreation(array $data): Model
    {
        return app(SimpanKonten::class)->jalankan($data, null, auth()->id());
    }
}
