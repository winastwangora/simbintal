<?php

namespace App\Modules\Wilayah\Filament\Resources;

use App\Modules\Wilayah\Filament\Resources\ImporWilayahResource\Pages\ListImporWilayah;
use App\Modules\Wilayah\Models\ImporWilayah;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ImporWilayahResource extends Resource
{
    protected static ?string $model = ImporWilayah::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArrowUpTray;

    protected static ?string $slug = 'impor-wilayah';

    protected static ?string $modelLabel = 'impor wilayah';

    protected static ?string $pluralModelLabel = 'impor wilayah';

    protected static string|\UnitEnum|null $navigationGroup = 'Master data';

    protected static ?int $navigationSort = 4;

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('id', 'desc')
            ->poll(fn () => ImporWilayah::whereIn('status', ['menunggu', 'diproses'])->exists() ? '3s' : null)
            ->columns([
                TextColumn::make('created_at')->label('Waktu')->dateTime('j M Y H:i'),
                TextColumn::make('nama_berkas')->label('Berkas')->limit(40),
                TextColumn::make('status')->label('Status')->badge()
                    ->formatStateUsing(fn (string $state) => ucfirst($state))
                    ->color(fn (string $state) => match ($state) {
                        'selesai' => 'success', 'gagal' => 'danger', 'diproses' => 'info', default => 'gray',
                    }),
                TextColumn::make('total')->label('Baris'),
                TextColumn::make('berhasil')->label('Berhasil'),
                TextColumn::make('ringkas')->label('Baru / diperbarui')
                    ->state(fn (ImporWilayah $r) => "{$r->kecamatan_baru} kec, {$r->desa_baru} desa/kel / {$r->diperbarui}"),
                TextColumn::make('anomali_jumlah')->label('Anomali')
                    ->state(fn (ImporWilayah $r) => $r->status === 'gagal' ? (string) $r->pesan_galat : (string) $r->jumlahAnomali())
                    ->wrap(),
            ])
            ->recordActions([
                Action::make('unduh_anomali')
                    ->label('Unduh anomali')
                    ->icon(Heroicon::OutlinedArrowDownTray)
                    ->visible(fn (ImporWilayah $r) => $r->jumlahAnomali() > 0)
                    ->authorize('view')
                    ->action(fn (ImporWilayah $record) => self::unduhAnomali($record)),
            ]);
    }

    public static function unduhAnomali(ImporWilayah $impor): StreamedResponse
    {
        return response()->streamDownload(function () use ($impor) {
            $f = fopen('php://output', 'w');
            fwrite($f, "\xEF\xBB\xBF"); // BOM agar Excel membaca UTF-8
            fputcsv($f, ['baris', 'kode_desa', 'pesan']);
            foreach ($impor->anomali ?? [] as $a) {
                fputcsv($f, [$a['baris'], $a['kode'], $a['pesan']]);
            }
            fclose($f);
        }, "anomali-impor-wilayah-{$impor->id}.csv", ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public static function getPages(): array
    {
        return ['index' => ListImporWilayah::route('/')];
    }
}
