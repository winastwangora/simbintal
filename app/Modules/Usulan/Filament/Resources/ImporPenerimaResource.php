<?php

namespace App\Modules\Usulan\Filament\Resources;

use App\Modules\Usulan\Filament\Resources\ImporPenerimaResource\Pages\ListImporPenerima;
use App\Modules\Usulan\Models\ImporPenerima;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** BPMN 01.3: impor penerima tahun lalu dan laporan anomalinya. */
class ImporPenerimaResource extends Resource
{
    protected static ?string $model = ImporPenerima::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUserGroup;

    protected static ?string $slug = 'impor-penerima';

    protected static ?string $modelLabel = 'impor penerima tahun lalu';

    protected static ?string $pluralModelLabel = 'impor penerima tahun lalu';

    protected static string|\UnitEnum|null $navigationGroup = 'Master data';

    protected static ?int $navigationSort = 5;

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('id', 'desc')
            ->poll(fn () => ImporPenerima::whereIn('status', ['menunggu', 'diproses'])->exists() ? '3s' : null)
            ->columns([
                TextColumn::make('created_at')->label('Waktu')->dateTime('j M Y H:i'),
                TextColumn::make('nama_berkas')->label('Berkas')->limit(40),
                TextColumn::make('status')->label('Status')->badge()
                    ->formatStateUsing(fn (string $state) => ucfirst($state))
                    ->color(fn (string $state) => match ($state) {
                        'selesai' => 'success', 'gagal' => 'danger', 'diproses' => 'info', default => 'gray',
                    }),
                TextColumn::make('total')->label('Baris'),
                TextColumn::make('berhasil')->label('Dimuat'),
                TextColumn::make('anomali_jumlah')->label('Anomali')
                    ->state(fn (ImporPenerima $r) => $r->status === 'gagal' ? (string) $r->pesan_galat : (string) $r->jumlahAnomali())
                    ->wrap(),
            ])
            ->recordActions([
                Action::make('unduh_anomali')
                    ->label('Unduh anomali')
                    ->icon(Heroicon::OutlinedArrowDownTray)
                    ->visible(fn (ImporPenerima $r) => $r->jumlahAnomali() > 0)
                    ->authorize('view')
                    ->action(fn (ImporPenerima $record) => self::unduhAnomali($record)),
            ]);
    }

    public static function unduhAnomali(ImporPenerima $impor): StreamedResponse
    {
        return response()->streamDownload(function () use ($impor) {
            $f = fopen('php://output', 'w');
            fwrite($f, "\xEF\xBB\xBF");
            fputcsv($f, ['baris', 'nik', 'pesan']);
            foreach ($impor->anomali ?? [] as $a) {
                fputcsv($f, [$a['baris'], $a['nik'], $a['pesan']]);
            }
            fclose($f);
        }, "anomali-impor-penerima-{$impor->id}.csv", ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public static function getPages(): array
    {
        return ['index' => ListImporPenerima::route('/')];
    }
}
