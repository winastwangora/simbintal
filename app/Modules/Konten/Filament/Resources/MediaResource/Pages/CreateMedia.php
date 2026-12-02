<?php

namespace App\Modules\Konten\Filament\Resources\MediaResource\Pages;

use App\Modules\Konten\Actions\UnggahMedia;
use App\Modules\Konten\Filament\Resources\MediaResource;
use DomainException;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class CreateMedia extends CreateRecord
{
    protected static string $resource = MediaResource::class;

    protected static bool $canCreateAnother = false;

    /** @param  array<string, mixed>  $data */
    protected function handleRecordCreation(array $data): Model
    {
        $disk = Storage::disk('local');
        $path = (string) $data['berkas'];

        try {
            $media = app(UnggahMedia::class)->jalankan(
                $disk->get($path) ?? '',
                basename($path),
                (string) $data['alt'],
                auth()->id(),
            );
        } catch (DomainException $e) {
            Notification::make()->title('Gambar ditolak')->body($e->getMessage())->danger()->send();

            $this->halt();

            throw $e; // halt() melempar Halt; ini pengaman bila perilakunya berubah.
        } finally {
            $disk->delete($path);
        }

        return $media;
    }
}
