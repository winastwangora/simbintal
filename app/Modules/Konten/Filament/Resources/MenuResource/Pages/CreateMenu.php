<?php

namespace App\Modules\Konten\Filament\Resources\MenuResource\Pages;

use App\Modules\Konten\Actions\SimpanMenu;
use App\Modules\Konten\Filament\Resources\MenuResource;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreateMenu extends CreateRecord
{
    protected static string $resource = MenuResource::class;

    /** @param  array<string, mixed>  $data */
    protected function handleRecordCreation(array $data): Model
    {
        /** @var array{label: string, url: string, parent_id?: int|null, urutan?: int|null, aktif?: bool|null} $data */
        return app(SimpanMenu::class)->jalankan($data);
    }
}
