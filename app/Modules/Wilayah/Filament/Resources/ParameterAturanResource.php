<?php

namespace App\Modules\Wilayah\Filament\Resources;

use App\Modules\Validasi\Support\KatalogAturan;
use App\Modules\Wilayah\Actions\AturParameterAturan;
use App\Modules\Wilayah\Enums\ProgramInsentif;
use App\Modules\Wilayah\Enums\TindakanAturan;
use App\Modules\Wilayah\Filament\Resources\ParameterAturanResource\Pages\ManageParameterAturan;
use App\Modules\Wilayah\Filament\Support\AksiAman;
use App\Modules\Wilayah\Models\ParameterAturan;
use App\Modules\Wilayah\Models\TahunAnggaran;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\KeyValue;
use Filament\Forms\Components\Select;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class ParameterAturanResource extends Resource
{
    protected static ?string $model = ParameterAturan::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedAdjustmentsHorizontal;

    protected static ?string $slug = 'parameter-aturan';

    protected static ?string $modelLabel = 'parameter aturan';

    protected static ?string $pluralModelLabel = 'parameter aturan validasi';

    protected static string|\UnitEnum|null $navigationGroup = 'Pengaturan';

    protected static ?int $navigationSort = 3;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('tahun_anggaran_id')->label('Tahun anggaran')
                ->options(fn () => TahunAnggaran::orderByDesc('tahun')->pluck('tahun', 'id')->all())
                ->default(fn () => TahunAnggaran::aktif()?->id)->required()->disabledOn('edit'),
            Select::make('program')->label('Program')->options(ProgramInsentif::opsi())->required()->disabledOn('edit'),
            Select::make('kode_aturan')->label('Aturan')->options(KatalogAturan::opsi())->required()->disabledOn('edit'),
            Select::make('tindakan')->label('Tindakan bila gagal')->options(TindakanAturan::opsi())->required(),
            KeyValue::make('nilai')->label('Nilai parameter')->keyLabel('Nama')->valueLabel('Isi')
                ->helperText('Mis. batas minimum. Kosongkan bila aturan tidak memakai nilai.'),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with('tahunAnggaran'))
            ->defaultSort('kode_aturan')
            ->columns([
                TextColumn::make('tahunAnggaran.tahun')->label('Tahun'),
                TextColumn::make('program')->label('Program')->formatStateUsing(fn (ProgramInsentif $state) => $state->label())->badge(),
                TextColumn::make('kode_aturan')->label('Aturan')->formatStateUsing(fn (string $state) => KatalogAturan::nama($state) === $state ? $state : "{$state}: ".KatalogAturan::nama($state))->wrap(),
                TextColumn::make('tindakan')->label('Tindakan')->badge()
                    ->formatStateUsing(fn (TindakanAturan $state) => ucfirst($state->value))
                    ->color(fn (TindakanAturan $state) => match ($state) {
                        TindakanAturan::Blokir => 'danger', TindakanAturan::Tandai => 'warning', TindakanAturan::Nonaktif => 'gray',
                    }),
                TextColumn::make('nilai')->label('Nilai')->formatStateUsing(fn ($state) => is_array($state) && $state !== [] ? json_encode($state, JSON_UNESCAPED_UNICODE) : '-'),
            ])
            ->filters([
                SelectFilter::make('tahun_anggaran_id')->label('Tahun anggaran')->options(fn () => TahunAnggaran::orderByDesc('tahun')->pluck('tahun', 'id')->all()),
                SelectFilter::make('program')->options(ProgramInsentif::opsi()),
            ])
            ->recordActions([
                EditAction::make()->using(fn (ParameterAturan $record, array $data, EditAction $action): ParameterAturan => AksiAman::bungkus($action, fn () => app(AturParameterAturan::class)->jalankan(
                    $record->tahun_anggaran_id, $record->program, $record->kode_aturan, TindakanAturan::from($data['tindakan']), $data['nilai'] ?: null,
                ))),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageParameterAturan::route('/')];
    }
}
