<?php

namespace App\Modules\Wilayah\Filament\Resources\KecamatanResource\Pages;

use App\Modules\Wilayah\Actions\SimpanKecamatan;
use App\Modules\Wilayah\Filament\Resources\KecamatanResource;
use App\Modules\Wilayah\Models\Kecamatan;
use DomainException;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;

class EditKecamatan extends EditRecord
{
    protected static string $resource = KecamatanResource::class;

    /** @param  array<string, mixed>  $data */
    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        try {
            /** @var Kecamatan $record */
            /** @var array{kode_kemendagri: string, nama: string, aktif?: bool|null} $data */
            return app(SimpanKecamatan::class)->jalankan($data, $record);
        } catch (DomainException $e) {
            Notification::make()->title('Gagal menyimpan')->body($e->getMessage())->danger()->send();
            $this->halt();

            throw $e;
        }
    }
}
