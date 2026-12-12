<?php

namespace App\Modules\Akun\Filament\Resources\AkunPemohonResource\Pages;

use App\Modules\Akun\Enums\StatusAkun;
use App\Modules\Akun\Filament\Resources\AkunPemohonResource;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

class ListAkunPemohon extends ListRecords
{
    protected static string $resource = AkunPemohonResource::class;

    /** @return array<string, Tab> */
    public function getTabs(): array
    {
        $jumlah = AkunPemohonResource::jumlahPerStatus();

        return ['semua' => Tab::make('Semua')->badge((int) $jumlah->sum())]
            + collect(AkunPemohonResource::STATUS)->mapWithKeys(fn (StatusAkun $s) => [$s->value => Tab::make($s->label())
                ->badge((int) ($jumlah[$s->value] ?? 0))
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', $s->value))])->all();
    }
}
