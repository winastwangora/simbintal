<?php

namespace App\Modules\Wilayah\Filament\Resources;

use App\Modules\Wilayah\Actions\HapusWilayah;
use App\Modules\Wilayah\Enums\JenisWilayah;
use App\Modules\Wilayah\Filament\Resources\DesaKelurahanResource\Pages\CreateDesaKelurahan;
use App\Modules\Wilayah\Filament\Resources\DesaKelurahanResource\Pages\EditDesaKelurahan;
use App\Modules\Wilayah\Filament\Resources\DesaKelurahanResource\Pages\ListDesaKelurahan;
use App\Modules\Wilayah\Models\DesaKelurahan;
use BackedEnum;
use DomainException;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

class DesaKelurahanResource extends Resource
{
    protected static ?string $model = DesaKelurahan::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedHomeModern;

    protected static ?string $recordTitleAttribute = 'nama';

    protected static ?string $slug = 'desa-kelurahan';

    protected static ?string $modelLabel = 'desa/kelurahan';

    protected static ?string $pluralModelLabel = 'desa dan kelurahan';

    protected static string|\UnitEnum|null $navigationGroup = 'Master data';

    protected static ?int $navigationSort = 2;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('kecamatan_id')->label('Kecamatan')->relationship('kecamatan', 'nama')->searchable()->preload()->required(),
            TextInput::make('kode_kemendagri')->label('Kode Kemendagri')->helperText('10 digit, diawali kode kecamatan. Contoh: 3603012001')->required()->maxLength(10),
            TextInput::make('nama')->label('Nama')->required()->maxLength(255),
            Select::make('jenis')
                ->label('Jenis')
                ->options(collect(JenisWilayah::cases())->mapWithKeys(fn (JenisWilayah $j) => [$j->value => $j->label()])->all())
                ->required(),
            TextInput::make('latitude')->label('Lintang')->numeric()->minValue(-90)->maxValue(90),
            TextInput::make('longitude')->label('Bujur')->numeric()->minValue(-180)->maxValue(180),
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
                TextColumn::make('jenis')->label('Jenis')->badge()->formatStateUsing(fn (JenisWilayah $state) => $state->label()),
                TextColumn::make('kecamatan.nama')->label('Kecamatan')->sortable(),
                IconColumn::make('aktif')->label('Aktif')->boolean(),
            ])
            ->filters([
                SelectFilter::make('kecamatan_id')->label('Kecamatan')->relationship('kecamatan', 'nama')->searchable()->preload(),
                SelectFilter::make('jenis')->options(collect(JenisWilayah::cases())->mapWithKeys(fn (JenisWilayah $j) => [$j->value => $j->label()])->all()),
                TernaryFilter::make('aktif')->label('Aktif'),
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
            ->action(function (DesaKelurahan $record) {
                try {
                    app(HapusWilayah::class)->jalankan($record);
                    Notification::make()->title('Desa/kelurahan dihapus')->success()->send();
                } catch (DomainException $e) {
                    Notification::make()->title('Tidak dapat dihapus')->body($e->getMessage())->danger()->send();
                }
            });
    }

    public static function getPages(): array
    {
        return [
            'index' => ListDesaKelurahan::route('/'),
            'create' => CreateDesaKelurahan::route('/create'),
            'edit' => EditDesaKelurahan::route('/{record}/edit'),
        ];
    }
}
