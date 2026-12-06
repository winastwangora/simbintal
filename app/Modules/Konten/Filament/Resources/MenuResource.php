<?php

namespace App\Modules\Konten\Filament\Resources;

use App\Modules\Konten\Filament\Resources\MenuResource\Pages\CreateMenu;
use App\Modules\Konten\Filament\Resources\MenuResource\Pages\EditMenu;
use App\Modules\Konten\Filament\Resources\MenuResource\Pages\ListMenu;
use App\Modules\Konten\Models\Menu;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class MenuResource extends Resource
{
    protected static ?string $model = Menu::class;

    protected static string|\UnitEnum|null $navigationGroup = 'Konten website';

    protected static ?int $navigationSort = 3;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBars3;

    protected static ?string $recordTitleAttribute = 'label';

    protected static ?string $slug = 'menu';

    protected static ?string $modelLabel = 'menu';

    protected static ?string $pluralModelLabel = 'menu navigasi';

    protected static ?string $navigationLabel = 'Menu navigasi';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('label')->label('Label')->required()->maxLength(100),
            TextInput::make('url')
                ->label('URL')
                ->helperText('Contoh: /profil atau https://contoh.go.id')
                ->required()
                ->maxLength(255)
                ->regex('#^(/|https?://)#i'),
            Select::make('parent_id')
                ->label('Induk (kosongkan untuk menu utama)')
                ->options(fn (?Menu $record) => Menu::query()
                    ->whereNull('parent_id')
                    ->when($record, fn ($q) => $q->whereKeyNot($record->getKey()))
                    ->orderBy('urutan')
                    ->pluck('label', 'id')
                    ->all())
                ->disabled(fn (?Menu $record) => $record !== null && Menu::where('parent_id', $record->getKey())->exists())
                ->helperText('Maksimal dua tingkat. Menu yang memiliki submenu tidak dapat dijadikan submenu.'),
            TextInput::make('urutan')->label('Urutan')->numeric()->default(0)->minValue(0),
            Toggle::make('aktif')->label('Tampil')->default(true),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('label')
            ->defaultSort('urutan')
            ->columns([
                TextColumn::make('label')->label('Label')->searchable(),
                TextColumn::make('url')->label('URL')->limit(40),
                TextColumn::make('induk.label')->label('Induk')->default('Menu utama'),
                TextColumn::make('urutan')->label('Urutan')->sortable(),
                IconColumn::make('aktif')->label('Tampil')->boolean(),
            ])
            ->recordActions([EditAction::make(), DeleteAction::make()])
            ->toolbarActions([BulkActionGroup::make([DeleteBulkAction::make()])]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListMenu::route('/'),
            'create' => CreateMenu::route('/create'),
            'edit' => EditMenu::route('/{record}/edit'),
        ];
    }
}
