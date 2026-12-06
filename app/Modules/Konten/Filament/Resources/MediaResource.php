<?php

namespace App\Modules\Konten\Filament\Resources;

use App\Modules\Konten\Actions\HapusMedia;
use App\Modules\Konten\Filament\Resources\MediaResource\Pages\CreateMedia;
use App\Modules\Konten\Filament\Resources\MediaResource\Pages\EditMedia;
use App\Modules\Konten\Filament\Resources\MediaResource\Pages\ListMedia;
use App\Modules\Konten\Models\Media;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class MediaResource extends Resource
{
    protected static ?string $model = Media::class;

    protected static string|\UnitEnum|null $navigationGroup = 'Konten website';

    protected static ?int $navigationSort = 2;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPhoto;

    protected static ?string $recordTitleAttribute = 'nama';

    protected static ?string $slug = 'media';

    protected static ?string $modelLabel = 'gambar';

    protected static ?string $pluralModelLabel = 'pustaka media';

    protected static ?string $navigationLabel = 'Pustaka media';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            FileUpload::make('berkas')
                ->label('Gambar')
                ->helperText('JPEG, PNG, atau WebP, maksimal 5 MB. Otomatis diubah ke WebP dalam beberapa ukuran.')
                ->disk('local')
                ->directory('media-tmp')
                ->image()
                ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])
                ->maxSize((int) config('simbintal.media.maks_ukuran_kb'))
                ->required()
                ->visibleOn('create'),
            TextInput::make('alt')
                ->label('Teks alternatif')
                ->helperText('Jelaskan isi gambar singkat untuk pembaca layar (WCAG).')
                ->required()
                ->maxLength(255),
            TextInput::make('nama')->label('Nama')->maxLength(200)->visibleOn('edit'),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('nama')
            ->defaultSort('created_at', 'desc')
            ->columns([
                ImageColumn::make('pratinjau')->label('')->state(fn (Media $r) => $r->url(480))->square()->size(56),
                TextColumn::make('nama')->label('Nama')->searchable(),
                TextColumn::make('alt')->label('Teks alternatif')->limit(40),
                TextColumn::make('lebar')->label('Ukuran')->formatStateUsing(fn (Media $r) => $r->lebar.' x '.$r->tinggi),
                TextColumn::make('created_at')->label('Diunggah')->dateTime('j M Y H:i')->sortable(),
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
            ->modalDescription('Berkas dihapus permanen. Konten yang memakainya kehilangan gambar utama.')
            ->action(function (Media $record) {
                app(HapusMedia::class)->jalankan($record);
                Notification::make()->title('Gambar dihapus')->success()->send();
            })
            ->successRedirectUrl(fn () => static::getUrl('index'));
    }

    public static function getPages(): array
    {
        return [
            'index' => ListMedia::route('/'),
            'create' => CreateMedia::route('/create'),
            'edit' => EditMedia::route('/{record}/edit'),
        ];
    }
}
