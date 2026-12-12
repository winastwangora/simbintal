<?php

namespace App\Modules\Konten\Filament\Resources;

use App\Modules\Konten\Actions\UbahStatusKonten;
use App\Modules\Konten\Actions\UnggahMedia;
use App\Modules\Konten\Enums\StatusKonten;
use App\Modules\Konten\Enums\TipeKonten;
use App\Modules\Konten\Filament\Resources\KontenResource\Pages\CreateKonten;
use App\Modules\Konten\Filament\Resources\KontenResource\Pages\EditKonten;
use App\Modules\Konten\Filament\Resources\KontenResource\Pages\ListKonten;
use App\Modules\Konten\Filament\Resources\KontenResource\RelationManagers\VersiRelationManager;
use App\Modules\Konten\Http\Controllers\PratinjauController;
use App\Modules\Konten\Models\Konten;
use BackedEnum;
use DomainException;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Exceptions\Halt;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\URL;

class KontenResource extends Resource
{
    protected static ?string $model = Konten::class;

    protected static string|\UnitEnum|null $navigationGroup = 'Konten website';

    protected static ?int $navigationSort = 1;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedNewspaper;

    protected static ?string $recordTitleAttribute = 'judul';

    protected static ?string $slug = 'konten';

    protected static ?string $modelLabel = 'konten';

    protected static ?string $pluralModelLabel = 'konten';

    protected static ?string $navigationLabel = 'Konten';

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(3)->components([
            Section::make('Informasi dasar')
                ->icon(Heroicon::OutlinedDocumentText)
                ->columnSpan(['default' => 3, 'lg' => 2])
                ->columns(2)
                ->schema([
                    Select::make('tipe')
                        ->label('Tipe')
                        ->options(collect(TipeKonten::cases())->mapWithKeys(fn (TipeKonten $t) => [$t->value => $t->label()])->all())
                        ->required()
                        ->disabledOn('edit'),
                    TextInput::make('judul')->label('Judul')->required()->maxLength(255),
                    TextInput::make('slug')
                        ->label('Slug (alamat)')
                        ->helperText('Kosongkan untuk dibuat otomatis dari judul.')
                        ->maxLength(255)
                        ->disabledOn('edit'),
                    Textarea::make('ringkasan')->label('Ringkasan')->helperText('Tampil di kartu daftar dan hasil pencarian. Maksimal 500 karakter.')->rows(3)->maxLength(500)->columnSpanFull(),
                ]),
            Section::make('Gambar unggulan')
                ->icon(Heroicon::OutlinedPhoto)
                ->columnSpan(['default' => 3, 'lg' => 1])
                ->schema([
                    Select::make('gambar_utama_id')
                        ->label('Gambar utama')
                        ->relationship('gambarUtama', 'nama')
                        ->searchable()
                        ->preload()
                        ->helperText('Tampil di kartu daftar, beranda, hasil pencarian, dan pratinjau media sosial. Pilih dari pustaka atau unggah baru (ikon +).')
                        ->createOptionForm([
                            FileUpload::make('berkas')
                                ->label('Berkas gambar (JPEG, PNG, atau WebP)')
                                ->image()
                                ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])
                                ->maxSize((int) config('simbintal.media.maks_ukuran_kb'))
                                ->storeFiles(false)
                                ->required(),
                            TextInput::make('alt')
                                ->label('Teks alternatif')
                                ->helperText('Jelaskan isi gambar untuk pembaca layar.')
                                ->required()
                                ->maxLength(255),
                        ])
                        ->createOptionUsing(function (array $data): int {
                            try {
                                return app(UnggahMedia::class)->jalankan($data['berkas']->get(), $data['berkas']->getClientOriginalName(), $data['alt'], auth()->id())->id;
                            } catch (DomainException $e) {
                                Notification::make()->title($e->getMessage())->danger()->send();

                                throw new Halt;
                            }
                        }),
                ]),
            Section::make('Isi konten')
                ->icon(Heroicon::OutlinedPencilSquare)
                ->columnSpanFull()
                ->schema([
                    RichEditor::make('isi')->label('Isi')->columnSpanFull(),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('judul')
            ->modifyQueryUsing(fn (Builder $query) => $query->with('gambarUtama'))
            ->defaultSort('updated_at', 'desc')
            ->columns([
                ImageColumn::make('gambar')
                    ->label('Gambar')
                    ->getStateUsing(fn (Konten $record) => $record->gambarUtama?->url(160))
                    ->imageHeight('2.75rem')
                    ->imageWidth('4.5rem')
                    ->extraImgAttributes(fn (Konten $record) => ['class' => 'rounded-md object-cover', 'alt' => ($record->gambarUtama ? 'Gambar: ' : 'Tanpa gambar: ').$record->judul])
                    ->defaultImageUrl('data:image/svg+xml,'.rawurlencode('<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 72 44"><rect width="72" height="44" fill="#f1e7ef"/></svg>')),
                TextColumn::make('judul')->label('Judul')->searchable()->limit(60),
                TextColumn::make('tipe')->label('Tipe')->badge()->formatStateUsing(fn (TipeKonten $state) => $state->label())->icon(fn (TipeKonten $state) => 'heroicon-o-'.$state->ikon())->color('primary'),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->formatStateUsing(fn (StatusKonten $state) => $state->label())
                    ->color(fn (StatusKonten $state) => match ($state) {
                        StatusKonten::Terbit => 'success',
                        StatusKonten::Terjadwal, StatusKonten::MenungguTinjauan => 'warning',
                        StatusKonten::Turun, StatusKonten::Arsip => 'gray',
                        default => 'info',
                    }),
                TextColumn::make('terbit_pada')->label('Terbit')->dateTime('j M Y H:i')->sortable(),
            ])
            ->filters([
                SelectFilter::make('status')->options(collect(StatusKonten::cases())->mapWithKeys(fn (StatusKonten $s) => [$s->value => $s->label()])->all()),
                SelectFilter::make('tipe')->options(collect(TipeKonten::cases())->mapWithKeys(fn (TipeKonten $t) => [$t->value => $t->label()])->all()),
                TrashedFilter::make(),
            ])
            ->recordActions([
                EditAction::make(),
                self::aksiPratinjau(),
                self::aksiAjukan(),
                self::aksiTerbitkan(),
                self::aksiTurunkan(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                    RestoreBulkAction::make(),
                ]),
            ]);
    }

    public static function aksiPratinjau(): Action
    {
        return Action::make('pratinjau')
            ->label('Pratinjau')
            ->icon(Heroicon::OutlinedEye)
            ->authorize('view')
            ->url(fn (Konten $record) => URL::temporarySignedRoute('pratinjau', now()->addMinutes(PratinjauController::MENIT), ['konten' => $record->ulid]))
            ->openUrlInNewTab();
    }

    public static function aksiAjukan(): Action
    {
        return Action::make('ajukan')
            ->label('Ajukan tinjauan')
            ->icon(Heroicon::OutlinedPaperAirplane)
            ->visible(fn (Konten $record) => $record->status === StatusKonten::Draf)
            ->authorize('ajukanTinjauan')
            ->requiresConfirmation()
            ->action(function (Konten $record) {
                app(UbahStatusKonten::class)->ajukanTinjauan($record);
                Notification::make()->title('Konten diajukan untuk ditinjau')->success()->send();
            });
    }

    public static function aksiTerbitkan(): Action
    {
        return Action::make('terbitkan')
            ->label('Terbitkan')
            ->icon(Heroicon::OutlinedCheckCircle)
            ->color('success')
            ->visible(fn (Konten $record) => in_array($record->status, [StatusKonten::Draf, StatusKonten::MenungguTinjauan, StatusKonten::Terjadwal, StatusKonten::Turun], true))
            ->authorize('terbitkan')
            ->schema([
                DateTimePicker::make('terbit_pada')
                    ->label('Jadwalkan terbit (kosongkan untuk terbit sekarang)')
                    ->minDate(now()),
            ])
            ->action(function (Konten $record, array $data) {
                $pada = filled($data['terbit_pada'] ?? null) ? Carbon::parse($data['terbit_pada']) : null;
                app(UbahStatusKonten::class)->terbitkan($record, $pada, auth()->id());
                Notification::make()->title($pada?->isFuture() ? 'Konten dijadwalkan' : 'Konten diterbitkan')->success()->send();
            });
    }

    public static function aksiTurunkan(): Action
    {
        return Action::make('turunkan')
            ->label('Turunkan')
            ->icon(Heroicon::OutlinedArrowDownCircle)
            ->color('danger')
            ->visible(fn (Konten $record) => $record->status === StatusKonten::Terbit)
            ->authorize('turunkan')
            ->schema([
                Textarea::make('alasan')->label('Alasan penurunan')->required()->maxLength(255),
            ])
            ->action(function (Konten $record, array $data) {
                app(UbahStatusKonten::class)->turunkan($record, $data['alasan']);
                Notification::make()->title('Konten diturunkan')->success()->send();
            });
    }

    public static function getRelations(): array
    {
        return [
            VersiRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListKonten::route('/'),
            'create' => CreateKonten::route('/create'),
            'edit' => EditKonten::route('/{record}/edit'),
        ];
    }

    public static function getRecordRouteBindingEloquentQuery(): Builder
    {
        return parent::getRecordRouteBindingEloquentQuery()
            ->withoutGlobalScopes([SoftDeletingScope::class]);
    }
}
