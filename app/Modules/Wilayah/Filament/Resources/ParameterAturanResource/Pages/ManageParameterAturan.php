<?php

namespace App\Modules\Wilayah\Filament\Resources\ParameterAturanResource\Pages;

use App\Modules\Wilayah\Actions\AturParameterAturan;
use App\Modules\Wilayah\Actions\SalinParameterBawaan;
use App\Modules\Wilayah\Enums\ProgramInsentif;
use App\Modules\Wilayah\Enums\TindakanAturan;
use App\Modules\Wilayah\Filament\Resources\ParameterAturanResource;
use App\Modules\Wilayah\Filament\Support\AksiAman;
use App\Modules\Wilayah\Models\TahunAnggaran;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ManageRecords;
use Illuminate\Database\Eloquent\Model;

class ManageParameterAturan extends ManageRecords
{
    protected static string $resource = ParameterAturanResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('salin_bawaan')
                ->label('Buat parameter bawaan')
                ->icon('heroicon-o-sparkles')
                ->authorize('create')
                ->modalDescription('Membuat parameter untuk aturan VAL-01 sampai VAL-09 yang belum diatur. Yang sudah diatur tidak ditimpa.')
                ->schema([
                    Select::make('tahun')->label('Tahun anggaran')->options(fn () => TahunAnggaran::orderByDesc('tahun')->pluck('tahun', 'id')->all())->default(fn () => TahunAnggaran::aktif()?->id)->required(),
                    Select::make('program')->label('Program')->options(ProgramInsentif::opsi())->required(),
                ])
                ->action(function (array $data, Action $action) {
                    $baru = AksiAman::bungkus($action, fn () => app(SalinParameterBawaan::class)->jalankan((int) $data['tahun'], ProgramInsentif::from($data['program'])));
                    Notification::make()->title("{$baru} parameter dibuat")->success()->send();
                }),
            CreateAction::make()->using(fn (array $data, CreateAction $action): Model => AksiAman::bungkus($action, fn () => app(AturParameterAturan::class)->jalankan(
                (int) $data['tahun_anggaran_id'], ProgramInsentif::from($data['program']), $data['kode_aturan'], TindakanAturan::from($data['tindakan']), $data['nilai'] ?: null,
            ))),
        ];
    }
}
