<?php

namespace App\Modules\Akun\Filament\Resources\AkunPetugasResource\Pages;

use App\Models\User;
use App\Modules\Akun\Actions\UbahDataAkun;
use App\Modules\Akun\Filament\Resources\AkunPetugasResource;
use DomainException;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;

class EditAkunPetugas extends EditRecord
{
    protected static string $resource = AkunPetugasResource::class;

    /** @param  array<string, mixed>  $data */
    protected function mutateFormDataBeforeFill(array $data): array
    {
        return $data + ['nama' => $data['name'] ?? ''];
    }

    protected function getHeaderActions(): array
    {
        return [
            AkunPetugasResource::aksiKirimUlang(),
            AkunPetugasResource::aksiUbahPeran(),
            AkunPetugasResource::aksiHakAkses(),
            AkunPetugasResource::aksiNonaktifkan(),
            AkunPetugasResource::aksiAktifkanKembali(),
        ];
    }

    /** @param  array<string, mixed>  $data */
    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        try {
            /** @var User $record */
            /** @var array{nama: string, email: string, no_ponsel?: string|null} $data */
            return app(UbahDataAkun::class)->jalankan($record, $data, auth()->user());
        } catch (DomainException $e) {
            Notification::make()->title('Gagal menyimpan')->body($e->getMessage())->danger()->send();
            $this->halt();

            throw $e;
        }
    }
}
