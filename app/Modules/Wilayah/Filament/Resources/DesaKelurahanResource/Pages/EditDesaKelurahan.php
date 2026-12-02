<?php

namespace App\Modules\Wilayah\Filament\Resources\DesaKelurahanResource\Pages;

use App\Modules\Wilayah\Actions\SimpanDesaKelurahan;
use App\Modules\Wilayah\Filament\Resources\DesaKelurahanResource;
use App\Modules\Wilayah\Models\DesaKelurahan;
use DomainException;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;

class EditDesaKelurahan extends EditRecord
{
    protected static string $resource = DesaKelurahanResource::class;

    /** @param  array<string, mixed>  $data */
    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        try {
            /** @var DesaKelurahan $record */
            /** @var array{kecamatan_id: int, kode_kemendagri: string, nama: string, jenis: string, latitude?: float|string|null, longitude?: float|string|null, aktif?: bool|null} $data */
            return app(SimpanDesaKelurahan::class)->jalankan($data, $record);
        } catch (DomainException $e) {
            Notification::make()->title('Gagal menyimpan')->body($e->getMessage())->danger()->send();
            $this->halt();

            throw $e;
        }
    }
}
