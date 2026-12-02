<?php

namespace App\Modules\Akun\Filament\Resources\AkunPetugasResource\Pages;

use App\Modules\Akun\Actions\BuatAkunPetugas;
use App\Modules\Akun\Filament\Resources\AkunPetugasResource;
use DomainException;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreateAkunPetugas extends CreateRecord
{
    protected static string $resource = AkunPetugasResource::class;

    protected static bool $canCreateAnother = false;

    /** @param  array<string, mixed>  $data */
    protected function handleRecordCreation(array $data): Model
    {
        try {
            /** @var array{nama: string, email: string, no_ponsel?: string|null, peran: string, wilayah_id?: int|null} $data */
            return app(BuatAkunPetugas::class)->jalankan($data);
        } catch (DomainException $e) {
            Notification::make()->title('Gagal membuat akun')->body($e->getMessage())->danger()->send();
            $this->halt();

            throw $e;
        }
    }

    protected function getCreatedNotificationTitle(): ?string
    {
        return 'Akun dibuat. Undangan aktivasi dikirim ke surel pengguna.';
    }
}
