<?php

namespace App\Modules\Wilayah\Filament\Resources\TahunAnggaranResource\Pages;

use App\Modules\Wilayah\Actions\AktifkanTahunAnggaran;
use App\Modules\Wilayah\Filament\Resources\TahunAnggaranResource;
use DomainException;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreateTahunAnggaran extends CreateRecord
{
    protected static string $resource = TahunAnggaranResource::class;

    /** @param  array<string, mixed>  $data */
    protected function handleRecordCreation(array $data): Model
    {
        try {
            return app(AktifkanTahunAnggaran::class)->buat((int) $data['tahun']);
        } catch (DomainException $e) {
            Notification::make()->title('Gagal menyimpan')->body($e->getMessage())->danger()->send();
            $this->halt();

            throw $e;
        }
    }
}
