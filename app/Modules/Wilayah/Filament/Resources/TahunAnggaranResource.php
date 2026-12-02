<?php

namespace App\Modules\Wilayah\Filament\Resources;

use App\Modules\Wilayah\Actions\AktifkanTahunAnggaran;
use App\Modules\Wilayah\Filament\Resources\TahunAnggaranResource\Pages\CreateTahunAnggaran;
use App\Modules\Wilayah\Filament\Resources\TahunAnggaranResource\Pages\ListTahunAnggaran;
use App\Modules\Wilayah\Models\TahunAnggaran;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class TahunAnggaranResource extends Resource
{
    protected static ?string $model = TahunAnggaran::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCalendarDays;

    protected static ?string $recordTitleAttribute = 'tahun';

    protected static ?string $slug = 'tahun-anggaran';

    protected static ?string $modelLabel = 'tahun anggaran';

    protected static ?string $pluralModelLabel = 'tahun anggaran';

    protected static string|\UnitEnum|null $navigationGroup = 'Master data';

    protected static ?int $navigationSort = 3;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('tahun')->label('Tahun anggaran')->numeric()->required()->minValue(2000)->maxValue(2100),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('tahun', 'desc')
            ->columns([
                TextColumn::make('tahun')->label('Tahun')->sortable(),
                IconColumn::make('aktif')->label('Aktif')->boolean(),
            ])
            ->recordActions([
                Action::make('aktifkan')
                    ->label('Jadikan aktif')
                    ->icon(Heroicon::OutlinedCheckCircle)
                    ->visible(fn (TahunAnggaran $record) => ! $record->aktif)
                    ->authorize('update')
                    ->requiresConfirmation()
                    ->modalDescription('Hanya satu tahun anggaran yang aktif. Tahun aktif sebelumnya dinonaktifkan.')
                    ->action(function (TahunAnggaran $record) {
                        app(AktifkanTahunAnggaran::class)->jalankan($record);
                        Notification::make()->title("Tahun anggaran {$record->tahun} aktif")->success()->send();
                    }),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListTahunAnggaran::route('/'),
            'create' => CreateTahunAnggaran::route('/create'),
        ];
    }
}
