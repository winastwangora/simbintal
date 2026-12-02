<?php

namespace App\Modules\Wilayah\Filament\Resources;

use App\Modules\Wilayah\Actions\AturNominal;
use App\Modules\Wilayah\Enums\ProgramInsentif;
use App\Modules\Wilayah\Filament\Resources\NominalInsentifResource\Pages\ManageNominalInsentif;
use App\Modules\Wilayah\Filament\Support\AksiAman;
use App\Modules\Wilayah\Models\NominalInsentif;
use App\Modules\Wilayah\Models\TahunAnggaran;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class NominalInsentifResource extends Resource
{
    protected static ?string $model = NominalInsentif::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBanknotes;

    protected static ?string $slug = 'nominal-insentif';

    protected static ?string $modelLabel = 'nominal insentif';

    protected static ?string $pluralModelLabel = 'nominal insentif';

    protected static string|\UnitEnum|null $navigationGroup = 'Pengaturan';

    protected static ?int $navigationSort = 2;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('tahun_anggaran_id')->label('Tahun anggaran')
                ->options(fn () => TahunAnggaran::orderByDesc('tahun')->pluck('tahun', 'id')->all())
                ->default(fn () => TahunAnggaran::aktif()?->id)->required()->disabledOn('edit'),
            Select::make('program')->label('Program')->options(ProgramInsentif::opsi())->required()->disabledOn('edit'),
            TextInput::make('nominal')->label('Nominal per penerima (Rp)')->numeric()->required()->minValue(1)->maxValue(100000000)->prefix('Rp'),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with('tahunAnggaran'))
            ->defaultSort('id', 'desc')
            ->columns([
                TextColumn::make('tahunAnggaran.tahun')->label('Tahun'),
                TextColumn::make('program')->label('Program')->formatStateUsing(fn (ProgramInsentif $state) => $state->label())->badge(),
                TextColumn::make('nominal')->label('Nominal')->formatStateUsing(fn (int $state) => 'Rp'.number_format($state, 0, ',', '.')),
            ])
            ->recordActions([
                EditAction::make()->using(fn (NominalInsentif $record, array $data, EditAction $action): NominalInsentif => AksiAman::bungkus($action, fn () => app(AturNominal::class)->jalankan(
                    $record->tahun_anggaran_id, $record->program, (int) $data['nominal'],
                ))),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageNominalInsentif::route('/')];
    }
}
