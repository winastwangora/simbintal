<?php

namespace App\Modules\Audit\Filament\Resources;

use App\Models\User;
use App\Modules\Audit\Filament\Resources\AuditLogResource\Pages\ListAuditLog;
use App\Modules\Audit\Models\AuditLog;
use BackedEnum;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/** US-12.2: penelusuran jejak audit (baca saja). Atribut sensitif sudah disamarkan saat dicatat. */
class AuditLogResource extends Resource
{
    protected static ?string $model = AuditLog::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedShieldCheck;

    protected static ?string $slug = 'jejak-audit';

    protected static ?string $modelLabel = 'catatan audit';

    protected static ?string $pluralModelLabel = 'jejak audit';

    protected static ?string $navigationLabel = 'Jejak audit';

    protected static string|\UnitEnum|null $navigationGroup = 'Akun';

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit(Model $record): bool
    {
        return false;
    }

    public static function canDelete(Model $record): bool
    {
        return false;
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            Section::make()->columns(2)->schema([
                TextEntry::make('created_at')->label('Waktu')->dateTime('j M Y H:i:s'),
                TextEntry::make('aksi')->label('Aksi'),
                TextEntry::make('user_id')->label('Pengguna')->formatStateUsing(fn ($state) => $state === null ? 'Sistem' : (User::find($state)->name ?? "#{$state}")),
                TextEntry::make('ip')->label('Alamat IP')->placeholder('-'),
                TextEntry::make('entitas')->label('Entitas')->placeholder('-'),
                TextEntry::make('entitas_id')->label('ID entitas')->placeholder('-'),
                TextEntry::make('data_sebelum')->label('Data sebelum')->formatStateUsing(fn ($state) => json_encode($state, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT))->placeholder('-')->columnSpanFull(),
                TextEntry::make('data_sesudah')->label('Data sesudah')->formatStateUsing(fn ($state) => json_encode($state, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT))->placeholder('-')->columnSpanFull(),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('id', 'desc')
            ->columns([
                TextColumn::make('created_at')->label('Waktu')->dateTime('j M Y H:i')->sortable(),
                TextColumn::make('aksi')->label('Aksi')->searchable(),
                TextColumn::make('user_id')->label('Pengguna')->formatStateUsing(fn ($state) => $state === null ? 'Sistem' : (User::find($state)->name ?? "#{$state}")),
                TextColumn::make('entitas')->label('Entitas')->toggleable(),
                TextColumn::make('entitas_id')->label('ID')->toggleable(),
            ])
            ->filters([
                SelectFilter::make('entitas')->label('Entitas')->options(fn () => AuditLog::query()->whereNotNull('entitas')->distinct()->orderBy('entitas')->pluck('entitas', 'entitas')->all()),
                Filter::make('rentang')->label('Rentang tanggal')->schema([DatePicker::make('dari')->label('Dari'), DatePicker::make('sampai')->label('Sampai')])
                    ->query(fn (Builder $query, array $data) => self::batasiTanggal($query, $data['dari'] ?? null, $data['sampai'] ?? null)),
            ])
            ->recordActions([ViewAction::make()]);
    }

    /**
     * @param  Builder<AuditLog>  $query
     * @return Builder<AuditLog>
     */
    public static function batasiTanggal(Builder $query, ?string $dari, ?string $sampai): Builder
    {
        return $query
            ->when($dari, fn (Builder $q, string $v) => $q->where('created_at', '>=', $v.' 00:00:00'))
            ->when($sampai, fn (Builder $q, string $v) => $q->where('created_at', '<=', $v.' 23:59:59'));
    }

    public static function getPages(): array
    {
        return ['index' => ListAuditLog::route('/')];
    }
}
