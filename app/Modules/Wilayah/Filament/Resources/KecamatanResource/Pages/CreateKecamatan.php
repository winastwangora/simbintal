<?php

namespace App\Modules\Wilayah\Filament\Resources\KecamatanResource\Pages;

use App\Modules\Wilayah\Actions\SimpanKecamatan;
use App\Modules\Wilayah\Filament\Resources\KecamatanResource;
use DomainException;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreateKecamatan extends CreateRecord
{
    protected static string $resource = KecamatanResource::class;

    /** @param  array<string, mixed>  $data */
    protected function handleRecordCreation(array $data): Model
    {
        try {
            /** @var array{kode_kemendagri: string, nama: string, aktif?: bool|null} $data */
            return app(SimpanKecamatan::class)->jalankan($data);
        } catch (DomainException $e) {
            Notification::make()->title('Gagal menyimpan')->body($e->getMessage())->danger()->send();
            $this->halt();

            throw $e;
        }
    }
}
