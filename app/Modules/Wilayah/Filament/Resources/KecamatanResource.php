<?php

namespace App\Modules\Wilayah\Filament\Resources;

use App\Modules\Wilayah\Actions\HapusWilayah;
use App\Modules\Wilayah\Filament\Resources\KecamatanResource\Pages\CreateKecamatan;
use App\Modules\Wilayah\Filament\Resources\KecamatanResource\Pages\EditKecamatan;
use App\Modules\Wilayah\Filament\Resources\KecamatanResource\Pages\ListKecamatan;
use App\Modules\Wilayah\Models\Kecamatan;
use BackedEnum;
use DomainException;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class KecamatanResource extends Resource
{
    protected static ?string $model = Kecamatan::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedMap;

    protected static ?string $recordTitleAttribute = 'nama';

    protected static ?string $slug = 'kecamatan';

    protected static ?string $modelLabel = 'kecamatan';

    protected static ?string $pluralModelLabel = 'kecamatan';

    protected static string|\UnitEnum|null $navigationGroup = 'Master data';

    protected static ?int $navigationSort = 1;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('kode_kemendagri')->label('Kode Kemendagri')->helperText('6 digit, tanpa titik. Contoh: 360301')->required()->maxLength(6),
            TextInput::make('nama')->label('Nama kecamatan')->required()->maxLength(255),
            Toggle::make('aktif')->label('Aktif')->default(true),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('kode_kemendagri')
            ->columns([
                TextColumn::make('kode_kemendagri')->label('Kode')->searchable()->sortable(),
                TextColumn::make('nama')->label('Nama')->searchable(),
                TextColumn::make('desa_kelurahan_count')->label('Desa/kelurahan')->counts('desaKelurahan'),
                IconColumn::make('aktif')->label('Aktif')->boolean(),
            ])
            ->recordActions([EditAction::make(), self::aksiHapus()]);
    }

    public static function aksiHapus(): Action
    {
        return Action::make('hapus')
            ->label('Hapus')
            ->icon(Heroicon::OutlinedTrash)
            ->color('danger')
            ->authorize('delete')
            ->requiresConfirmation()
            ->modalDescription('Hanya wilayah yang belum dipakai yang dapat dihapus. Selebihnya nonaktifkan.')
            ->action(function (Kecamatan $record) {
                try {
                    app(HapusWilayah::class)->jalankan($record);
                    Notification::make()->title('Kecamatan dihapus')->success()->send();
                } catch (DomainException $e) {
                    Notification::make()->title('Tidak dapat dihapus')->body($e->getMessage())->danger()->send();
                }
            });
    }

    public static function getPages(): array
    {
        return [
            'index' => ListKecamatan::route('/'),
            'create' => CreateKecamatan::route('/create'),
            'edit' => EditKecamatan::route('/{record}/edit'),
        ];
    }
}
