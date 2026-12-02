<?php

namespace App\Modules\Konten\Filament\Resources\MenuResource\Pages;

use App\Modules\Konten\Actions\SimpanMenu;
use App\Modules\Konten\Filament\Resources\MenuResource;
use App\Modules\Konten\Models\Menu;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;

class EditMenu extends EditRecord
{
    protected static string $resource = MenuResource::class;

    protected function getHeaderActions(): array
    {
        return [DeleteAction::make()];
    }

    /** @param  array<string, mixed>  $data */
    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        /** @var Menu $record */
        /** @var array{label: string, url: string, parent_id?: int|null, urutan?: int|null, aktif?: bool|null} $data */
        return app(SimpanMenu::class)->jalankan($data, $record);
    }
}
