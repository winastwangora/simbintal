<?php

namespace App\Modules\Akun\Filament\Resources;

use App\Models\User;
use App\Modules\Akun\Actions\KirimUlangUndangan;
use App\Modules\Akun\Actions\NonaktifkanAkun;
use App\Modules\Akun\Actions\UbahHakAkses;
use App\Modules\Akun\Actions\UbahPeranAkun;
use App\Modules\Akun\Enums\StatusAkun;
use App\Modules\Akun\Filament\Resources\AkunPetugasResource\Pages\CreateAkunPetugas;
use App\Modules\Akun\Filament\Resources\AkunPetugasResource\Pages\EditAkunPetugas;
use App\Modules\Akun\Filament\Resources\AkunPetugasResource\Pages\ListAkunPetugas;
use App\Modules\Akun\Support\NamaWilayah;
use App\Modules\Akun\Support\PeranPetugas;
use BackedEnum;
use Carbon\CarbonInterface;
use DomainException;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/** US-1.3, US-1.4, US-1.5, US-1.7: pengelolaan akun petugas (pemohon dikelola lewat verifikasi desa). */
class AkunPetugasResource extends Resource
{
    protected static ?string $model = User::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUserGroup;

    protected static ?string $recordTitleAttribute = 'name';

    protected static ?string $slug = 'akun-petugas';

    protected static ?string $modelLabel = 'akun petugas';

    protected static ?string $pluralModelLabel = 'akun petugas';

    protected static ?string $navigationLabel = 'Akun petugas';

    protected static string|\UnitEnum|null $navigationGroup = 'Akun';

    /** @return array<string, string> */
    public static function opsiPeran(): array
    {
        return [
            'operator_desa' => 'Operator Desa/Kelurahan',
            'kasi_kecamatan' => 'Kasi PMD Kecamatan',
            'camat' => 'Camat',
            'mui_kecamatan' => 'Ketua MUI Kecamatan',
            'admin_kesra' => 'Admin Kesra / Tim Verifikator',
            'mui_kabupaten' => 'MUI Kabupaten',
            'pimpinan' => 'Pimpinan',
        ];
    }

    /** Hanya akun petugas; akun pemohon tidak muncul di sini. */
    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->whereHas('roles', fn (Builder $q) => $q->whereIn('name', PeranPetugas::semua()));
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('nama')->label('Nama lengkap')->required()->maxLength(255),
            TextInput::make('email')->label('Surel')->email()->required()->maxLength(255),
            TextInput::make('no_ponsel')->label('Nomor ponsel')->tel()->maxLength(20)->helperText('Opsional. 9 sampai 15 digit.'),
            Select::make('peran')
                ->label('Peran')
                ->options(self::opsiPeran())
                ->required()
                ->live()
                ->afterStateUpdated(fn (callable $set) => $set('wilayah_id', null))
                ->visibleOn('create'),
            Select::make('wilayah_id')
                ->label('Cakupan wilayah')
                ->options(fn (Get $get) => NamaWilayah::opsi($get('peran')))
                ->searchable()
                ->required(fn (Get $get) => (PeranPetugas::WILAYAH[$get('peran') ?? ''] ?? null) !== null)
                ->visible(fn (Get $get) => (PeranPetugas::WILAYAH[$get('peran') ?? ''] ?? null) !== null)
                ->visibleOn('create'),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with('roles'))
            ->defaultSort('name')
            ->columns([
                TextColumn::make('name')->label('Nama')->searchable()->sortable(),
                TextColumn::make('email')->label('Surel')->searchable(),
                TextColumn::make('peran')
                    ->label('Peran')
                    ->state(fn (User $r) => self::opsiPeran()[$r->getRoleNames()->first() ?? ''] ?? '-')
                    ->badge(),
                TextColumn::make('wilayah')
                    ->label('Cakupan')
                    ->state(fn (User $r) => NamaWilayah::untuk($r->wilayah_type, $r->wilayah_id)),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->formatStateUsing(fn (StatusAkun $state) => $state->label())
                    ->color(fn (StatusAkun $state) => match ($state) {
                        StatusAkun::Aktif => 'success',
                        StatusAkun::MenungguAktivasi => 'warning',
                        StatusAkun::Nonaktif => 'gray',
                        default => 'info',
                    }),
                // Teks + ikon (bukan ikon saja) agar tautan baris punya nama yang terbaca pembaca layar.
                TextColumn::make('dua_faktor')
                    ->label('2FA')
                    ->state(fn (User $r) => $r->wajibDuaFaktor() ? ($r->punyaDuaFaktor() ? 'Aktif' : 'Belum aktif') : 'Tidak wajib')
                    ->badge()
                    ->color(fn (string $state) => match ($state) {
                        'Aktif' => 'success',
                        'Belum aktif' => 'danger',
                        default => 'gray',
                    })
                    ->icon(fn (string $state) => match ($state) {
                        'Aktif' => Heroicon::OutlinedCheckCircle,
                        'Belum aktif' => Heroicon::OutlinedXCircle,
                        default => Heroicon::OutlinedMinusCircle,
                    })
                    ->tooltip('Wajib untuk Admin Kesra dan MUI Kabupaten'),
                TextColumn::make('last_login_at')
                    ->label('Login terakhir')
                    // Teks biasa, bukan placeholder: gaya placeholder Filament tidak lolos kontras WCAG AA.
                    ->formatStateUsing(fn ($state) => $state instanceof CarbonInterface ? $state->diffForHumans() : 'Belum pernah')
                    ->default('Belum pernah')
                    ->sortable()
                    ->description(fn (User $r) => self::tidakDipakai($r) ? 'Tidak dipakai > '.config('simbintal.akun.tidak_dipakai_hari').' hari' : null),
            ])
            ->filters([
                SelectFilter::make('peran')
                    ->label('Peran')
                    ->options(self::opsiPeran())
                    ->query(fn (Builder $query, array $data) => filled($data['value'] ?? null) ? $query->whereHas('roles', fn (Builder $r) => $r->where('name', $data['value'])) : $query),
                SelectFilter::make('status')
                    ->options(collect(StatusAkun::cases())->mapWithKeys(fn (StatusAkun $s) => [$s->value => $s->label()])->all()),
                // US-1.7 / AUTH-09: tinjauan akses.
                Filter::make('tidak_dipakai')
                    ->label('Tidak dipakai (tinjauan akses)')
                    ->query(fn (Builder $query) => $query->where('status', StatusAkun::Aktif->value)->where(
                        fn (Builder $w) => $w->whereNull('last_login_at')->orWhere('last_login_at', '<', now()->subDays((int) config('simbintal.akun.tidak_dipakai_hari'))),
                    )),
            ])
            ->recordActions([
                EditAction::make(),
                self::aksiKirimUlang(),
                self::aksiUbahPeran(),
                self::aksiHakAkses(),
                self::aksiNonaktifkan(),
                self::aksiAktifkanKembali(),
            ]);
    }

    public static function tidakDipakai(User $u): bool
    {
        if ($u->status !== StatusAkun::Aktif) {
            return false;
        }

        $batas = now()->subDays((int) config('simbintal.akun.tidak_dipakai_hari'));

        return $u->last_login_at === null ? $u->created_at < $batas : $u->last_login_at < $batas;
    }

    /** @param  callable(): mixed  $jalankan */
    private static function coba(callable $jalankan, string $berhasil): void
    {
        try {
            $jalankan();
            Notification::make()->title($berhasil)->success()->send();
        } catch (DomainException $e) {
            Notification::make()->title('Tidak dapat diproses')->body($e->getMessage())->danger()->send();
        }
    }

    public static function aksiKirimUlang(): Action
    {
        return Action::make('kirim_ulang')
            ->label('Kirim ulang undangan')
            ->icon(Heroicon::OutlinedEnvelope)
            ->visible(fn (User $r) => $r->status === StatusAkun::MenungguAktivasi)
            ->authorize('update')
            ->action(fn (User $record) => self::coba(fn () => app(KirimUlangUndangan::class)->jalankan($record), 'Undangan dikirim ulang'));
    }

    public static function aksiUbahPeran(): Action
    {
        return Action::make('ubah_peran')
            ->label('Ubah peran')
            ->icon(Heroicon::OutlinedArrowsRightLeft)
            ->authorize('ubahPeran')
            ->modalDescription('Sesi akun ini akan diputus dan cakupan wilayah disesuaikan.')
            ->fillForm(fn (User $r) => ['peran' => $r->getRoleNames()->first()])
            ->schema([
                Select::make('peran')->label('Peran baru')->options(self::opsiPeran())->required()->live()->afterStateUpdated(fn (callable $set) => $set('wilayah_id', null)),
                Select::make('wilayah_id')
                    ->label('Cakupan wilayah')
                    ->options(fn (Get $get) => NamaWilayah::opsi($get('peran')))
                    ->searchable()
                    ->required(fn (Get $get) => (PeranPetugas::WILAYAH[$get('peran') ?? ''] ?? null) !== null)
                    ->visible(fn (Get $get) => (PeranPetugas::WILAYAH[$get('peran') ?? ''] ?? null) !== null),
            ])
            ->action(fn (User $record, array $data) => self::coba(
                fn () => app(UbahPeranAkun::class)->jalankan($record, $data['peran'], $data['wilayah_id'] ?? null, auth()->user()),
                'Peran diubah',
            ));
    }

    public static function aksiHakAkses(): Action
    {
        return Action::make('hak_akses')
            ->label('Hak akses tambahan')
            ->icon(Heroicon::OutlinedKey)
            ->authorize('updatePermissions')
            ->visible(fn (User $r) => $r->hasRole('admin_kesra'))
            ->fillForm(fn (User $r) => ['izin' => $r->getDirectPermissions()->pluck('name')->all()])
            ->schema([
                CheckboxList::make('izin')
                    ->label('Hak akses tambahan Admin Kesra')
                    ->options([
                        'kelola-akun' => 'Kelola akun',
                        'edit-konten' => 'Edit konten',
                        'terbitkan-konten' => 'Terbitkan konten',
                        'lihat-audit' => 'Lihat jejak audit',
                    ]),
            ])
            ->action(fn (User $record, array $data) => self::coba(
                fn () => app(UbahHakAkses::class)->jalankan(auth()->user(), $record, array_values($data['izin'] ?? [])),
                'Hak akses diperbarui',
            ));
    }

    public static function aksiNonaktifkan(): Action
    {
        return Action::make('nonaktifkan')
            ->label('Nonaktifkan')
            ->icon(Heroicon::OutlinedNoSymbol)
            ->color('danger')
            ->visible(fn (User $r) => in_array($r->status, [StatusAkun::Aktif, StatusAkun::MenungguAktivasi], true))
            ->authorize('nonaktifkan')
            ->requiresConfirmation()
            ->modalDescription('Akun tidak dihapus. Sesi dan token akun ini dicabut dan tidak dapat masuk lagi.')
            ->action(fn (User $record) => self::coba(fn () => app(NonaktifkanAkun::class)->jalankan($record, auth()->user()), 'Akun dinonaktifkan'));
    }

    public static function aksiAktifkanKembali(): Action
    {
        return Action::make('aktifkan_kembali')
            ->label('Aktifkan kembali')
            ->icon(Heroicon::OutlinedCheckCircle)
            ->visible(fn (User $r) => $r->status === StatusAkun::Nonaktif)
            ->authorize('update')
            ->requiresConfirmation()
            ->action(fn (User $record) => self::coba(fn () => app(NonaktifkanAkun::class)->aktifkanKembali($record, auth()->user()), 'Akun diaktifkan kembali'));
    }

    public static function getPages(): array
    {
        return [
            'index' => ListAkunPetugas::route('/'),
            'create' => CreateAkunPetugas::route('/create'),
            'edit' => EditAkunPetugas::route('/{record}/edit'),
        ];
    }
}
