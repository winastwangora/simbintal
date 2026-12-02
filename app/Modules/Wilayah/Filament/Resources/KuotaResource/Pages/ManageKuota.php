<?php

namespace App\Modules\Wilayah\Filament\Resources\KuotaResource\Pages;

use App\Modules\Wilayah\Actions\AturKuota;
use App\Modules\Wilayah\Actions\IsiKuotaBawaan;
use App\Modules\Wilayah\Enums\ProgramInsentif;
use App\Modules\Wilayah\Filament\Resources\KuotaResource;
use App\Modules\Wilayah\Filament\Support\AksiAman;
use App\Modules\Wilayah\Models\TahunAnggaran;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ManageRecords;
use Illuminate\Database\Eloquent\Model;

class ManageKuota extends ManageRecords
{
    protected static string $resource = KuotaResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('isi_bawaan')
                ->label('Isi kuota bawaan')
                ->icon('heroicon-o-sparkles')
                ->authorize('create')
                ->modalDescription('Membuat kuota untuk semua desa/kelurahan aktif yang belum punya. Guru Ngaji 12; Pemulasaran Jenazah tanpa batas. Kuota yang sudah ada tidak diubah.')
                ->schema([
                    Select::make('tahun')->label('Tahun anggaran')->options(fn () => TahunAnggaran::orderByDesc('tahun')->pluck('tahun', 'id')->all())->default(fn () => TahunAnggaran::aktif()?->id)->required(),
                    Select::make('program')->label('Program')->options(ProgramInsentif::opsi())->required(),
                ])
                ->action(function (array $data, Action $action) {
                    $dibuat = AksiAman::bungkus($action, fn () => app(IsiKuotaBawaan::class)->jalankan((int) $data['tahun'], ProgramInsentif::from($data['program'])));
                    Notification::make()->title("{$dibuat} kuota dibuat")->success()->send();
                }),
            CreateAction::make()->using(function (array $data, CreateAction $action): Model {
                return AksiAman::bungkus($action, fn () => app(AturKuota::class)->jalankan(
                    (int) $data['desa_kelurahan_id'], (int) $data['tahun_anggaran_id'], ProgramInsentif::from($data['program']), $this->jumlah($data),
                ));
            }),
        ];
    }

    /** @param  array<string, mixed>  $data */
    private function jumlah(array $data): ?int
    {
        return filled($data['jumlah'] ?? null) ? (int) $data['jumlah'] : null;
    }
}
