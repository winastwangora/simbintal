<?php

namespace App\Modules\Wilayah\Filament\Resources;

use App\Modules\Wilayah\Actions\AturKuota;
use App\Modules\Wilayah\Actions\AturKuotaMassal;
use App\Modules\Wilayah\Enums\ProgramInsentif;
use App\Modules\Wilayah\Filament\Resources\KuotaResource\Pages\ManageKuota;
use App\Modules\Wilayah\Filament\Support\AksiAman;
use App\Modules\Wilayah\Models\DesaKelurahan;
use App\Modules\Wilayah\Models\Kecamatan;
use App\Modules\Wilayah\Models\Kuota;
use App\Modules\Wilayah\Models\TahunAnggaran;
use BackedEnum;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\HtmlString;

class KuotaResource extends Resource
{
    protected static ?string $model = Kuota::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUsers;

    protected static ?string $slug = 'kuota';

    protected static ?string $modelLabel = 'kuota';

    protected static ?string $pluralModelLabel = 'kuota';

    protected static string|\UnitEnum|null $navigationGroup = 'Pengaturan';

    protected static ?int $navigationSort = 1;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('tahun_anggaran_id')->label('Tahun anggaran')
                ->options(fn () => TahunAnggaran::orderByDesc('tahun')->pluck('tahun', 'id')->all())
                ->default(fn () => TahunAnggaran::aktif()?->id)->required()->disabledOn('edit'),
            Select::make('program')->label('Program')->options(ProgramInsentif::opsi())->required()->disabledOn('edit'),
            Select::make('desa_kelurahan_id')->label('Desa/kelurahan')
                ->searchable()
                ->getSearchResultsUsing(fn (string $search) => DesaKelurahan::where('aktif', true)->where('nama', 'like', "%{$search}%")->limit(30)->pluck('nama', 'id')->all())
                ->getOptionLabelUsing(fn ($value) => DesaKelurahan::find($value)?->nama)
                ->required()->disabledOn('edit'),
            TextInput::make('jumlah')->label('Kuota')->numeric()->minValue(0)->maxValue(1000)
                ->helperText('Kosongkan hanya untuk Pemulasaran Jenazah (tanpa batas). Tidak boleh kurang dari jumlah yang sudah terpilih.'),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['desaKelurahan.kecamatan', 'tahunAnggaran']))
            ->defaultSort('id', 'desc')
            ->columns([
                TextColumn::make('tahunAnggaran.tahun')->label('Tahun'),
                TextColumn::make('program')->label('Program')->formatStateUsing(fn (ProgramInsentif $state) => $state->label())->badge(),
                TextColumn::make('desaKelurahan.nama')->label('Desa/kelurahan')->searchable(),
                TextColumn::make('desaKelurahan.kecamatan.nama')->label('Kecamatan'),
                TextColumn::make('jumlah')->label('Kuota')->default('Tanpa batas'),
                TextColumn::make('terpilih')->label('Terpilih'),
                TextColumn::make('sisa')->label('Sisa')->state(fn (Kuota $r) => $r->sisa() ?? 'Tanpa batas'),
            ])
            ->filters([
                SelectFilter::make('tahun_anggaran_id')->label('Tahun anggaran')->options(fn () => TahunAnggaran::orderByDesc('tahun')->pluck('tahun', 'id')->all()),
                SelectFilter::make('program')->options(ProgramInsentif::opsi()),
                SelectFilter::make('kecamatan')->label('Kecamatan')
                    ->options(fn () => Kecamatan::orderBy('kode_kemendagri')->pluck('nama', 'id')->all())
                    ->query(fn (Builder $query, array $data) => filled($data['value'] ?? null)
                        ? $query->whereHas('desaKelurahan', fn (Builder $d) => $d->where('kecamatan_id', $data['value']))
                        : $query),
            ])
            ->recordActions([
                EditAction::make()->using(fn (Kuota $record, array $data, EditAction $action): Kuota => AksiAman::bungkus($action, fn () => app(AturKuota::class)->jalankan(
                    $record->desa_kelurahan_id, $record->tahun_anggaran_id, $record->program, filled($data['jumlah'] ?? null) ? (int) $data['jumlah'] : null,
                ))),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    BulkAction::make('ubah_kuota_massal')
                        ->label('Ubah kuota terpilih')
                        ->icon(Heroicon::OutlinedPencilSquare)
                        ->authorizeIndividualRecords('update')
                        ->modalHeading('Ubah kuota desa/kelurahan terpilih')
                        ->modalDescription('Semua baris yang dipilih diberi kuota yang sama. Baris yang tidak memenuhi syarat dilewati dan dilaporkan.')
                        ->schema([
                            TextInput::make('jumlah')->label('Kuota')->numeric()->minValue(0)->maxValue(1000)
                                ->helperText('Kosongkan hanya untuk Pemulasaran Jenazah (tanpa batas). Tidak boleh kurang dari jumlah yang sudah terpilih.'),
                        ])
                        ->deselectRecordsAfterCompletion()
                        ->action(function (Collection $records, array $data) {
                            $hasil = app(AturKuotaMassal::class)->jalankan($records, filled($data['jumlah'] ?? null) ? (int) $data['jumlah'] : null);
                            $notifikasi = Notification::make()->title("{$hasil['berhasil']} kuota diubah");

                            if ($hasil['gagal'] === []) {
                                $notifikasi->success()->send();

                                return;
                            }

                            $notifikasi->title("{$hasil['berhasil']} kuota diubah, ".count($hasil['gagal']).' tidak dapat diubah')
                                ->body(new HtmlString(implode('<br>', array_map(e(...), [
                                    ...array_slice($hasil['gagal'], 0, 5),
                                    ...(count($hasil['gagal']) > 5 ? ['dan '.(count($hasil['gagal']) - 5).' baris lainnya.'] : []),
                                ]))))
                                ->warning()->persistent()->send();
                        }),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageKuota::route('/')];
    }
}
