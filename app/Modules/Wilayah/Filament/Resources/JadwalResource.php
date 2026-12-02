<?php

namespace App\Modules\Wilayah\Filament\Resources;

use App\Modules\Wilayah\Actions\AturJadwal;
use App\Modules\Wilayah\Enums\ProgramInsentif;
use App\Modules\Wilayah\Enums\TahapJadwal;
use App\Modules\Wilayah\Filament\Resources\JadwalResource\Pages\ManageJadwal;
use App\Modules\Wilayah\Filament\Support\AksiAman;
use App\Modules\Wilayah\Models\Jadwal;
use App\Modules\Wilayah\Models\TahunAnggaran;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;

class JadwalResource extends Resource
{
    protected static ?string $model = Jadwal::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClock;

    protected static ?string $slug = 'jadwal';

    protected static ?string $modelLabel = 'jadwal';

    protected static ?string $pluralModelLabel = 'jadwal tahapan';

    protected static string|\UnitEnum|null $navigationGroup = 'Pengaturan';

    protected static ?int $navigationSort = 4;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('tahun_anggaran_id')->label('Tahun anggaran')
                ->options(fn () => TahunAnggaran::orderByDesc('tahun')->pluck('tahun', 'id')->all())
                ->default(fn () => TahunAnggaran::aktif()?->id)->required()->disabledOn('edit'),
            Select::make('program')->label('Program')->options(ProgramInsentif::opsi())->required()->disabledOn('edit'),
            Select::make('tahap')->label('Tahap')->options(TahapJadwal::opsi())->required()->disabledOn('edit'),
            DateTimePicker::make('mulai')->label('Mulai (WIB)')->seconds(false)->required(),
            DateTimePicker::make('selesai')->label('Selesai (WIB)')->seconds(false)->required()->after('mulai')
                ->helperText('Di luar rentang ini, tombol aksi tahap terkait nonaktif dan server menolak aksinya.'),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with('tahunAnggaran'))
            ->defaultSort('mulai')
            ->columns([
                TextColumn::make('tahunAnggaran.tahun')->label('Tahun'),
                TextColumn::make('program')->label('Program')->formatStateUsing(fn (ProgramInsentif $state) => $state->label())->badge(),
                TextColumn::make('tahap')->label('Tahap')->formatStateUsing(fn (TahapJadwal $state) => $state->label())->wrap(),
                TextColumn::make('mulai')->label('Mulai')->dateTime('j M Y H:i'),
                TextColumn::make('selesai')->label('Selesai')->dateTime('j M Y H:i'),
                IconColumn::make('berlangsung')->label('Berlangsung')->state(fn (Jadwal $r) => $r->sedangBerlangsung())->boolean(),
            ])
            ->filters([
                SelectFilter::make('tahun_anggaran_id')->label('Tahun anggaran')->options(fn () => TahunAnggaran::orderByDesc('tahun')->pluck('tahun', 'id')->all()),
                SelectFilter::make('program')->options(ProgramInsentif::opsi()),
            ])
            ->recordActions([
                EditAction::make()->using(fn (Jadwal $record, array $data, EditAction $action): Jadwal => AksiAman::bungkus($action, fn () => app(AturJadwal::class)->jalankan(
                    $record->tahun_anggaran_id, $record->program, $record->tahap, Carbon::parse($data['mulai']), Carbon::parse($data['selesai']),
                ))),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageJadwal::route('/')];
    }
}
