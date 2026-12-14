<?php

namespace App\Modules\Akun\Filament\Resources;

use App\Models\User;
use App\Modules\Akun\Actions\CabutSesi;
use App\Modules\Akun\Actions\HapusAkunMenungguOtp;
use App\Modules\Akun\Actions\KelolaOtp;
use App\Modules\Akun\Actions\MintaAturUlangSandi;
use App\Modules\Akun\Actions\NonaktifkanAkun;
use App\Modules\Akun\Actions\UbahDataAkun;
use App\Modules\Akun\Enums\StatusAkun;
use App\Modules\Akun\Filament\Resources\AkunPemohonResource\Pages\ListAkunPemohon;
use App\Modules\Akun\Filament\Resources\AkunPemohonResource\Pages\ViewAkunPemohon;
use App\Modules\Akun\Models\Pemohon;
use App\Modules\Akun\Models\VerifikasiAkun;
use App\Modules\Akun\Support\BlindIndex;
use App\Modules\Audit\Actions\CatatAudit;
use App\Modules\Usulan\Models\Usulan;
use App\Modules\Wilayah\Enums\ProgramInsentif;
use App\Modules\Wilayah\Models\Kecamatan;
use BackedEnum;
use Carbon\CarbonInterface;
use DomainException;
use Filament\Actions\Action;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Akun pemohon di panel Admin: jumlah per status, daftar, detail, dan aksi akun. Menurut dokumen feedback QA No. 6,
 * Admin perlu mengelola akun pemohon dan mengetahui jumlahnya; verifikasi akun tetap wewenang operator desa.
 */
class AkunPemohonResource extends Resource
{
    protected static ?string $model = User::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedIdentification;

    protected static ?string $recordTitleAttribute = 'name';

    protected static ?string $slug = 'akun-pemohon';

    protected static ?string $modelLabel = 'akun pemohon';

    protected static ?string $pluralModelLabel = 'akun pemohon';

    protected static ?string $navigationLabel = 'Akun pemohon';

    protected static string|\UnitEnum|null $navigationGroup = 'Akun';

    /** @var list<StatusAkun> */
    public const STATUS = [StatusAkun::MenungguOtp, StatusAkun::MenungguVerifikasi, StatusAkun::PerluPerbaikan, StatusAkun::Terverifikasi, StatusAkun::Ditolak, StatusAkun::Nonaktif];

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->whereHas('roles', fn (Builder $q) => $q->where('name', 'pemohon'));
    }

    /** @return Collection<string, int> jumlah akun pemohon per nilai status */
    public static function jumlahPerStatus(): Collection
    {
        return User::query()->whereHas('roles', fn (Builder $q) => $q->where('name', 'pemohon'))
            ->selectRaw('status, count(*) as n')->groupBy('status')->pluck('n', 'status')->map(fn ($n) => (int) $n);
    }

    public static function pemohon(User $u): ?Pemohon
    {
        return $u->pemohon;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with('pemohon.desaKelurahan.kecamatan'))
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('name')->label('Nama')->searchable()->sortable(),
                TextColumn::make('email')->label('Surel')->searchable(),
                TextColumn::make('nik')
                    ->label('NIK')
                    ->state(fn (User $r) => self::pemohon($r)?->nikTersamar() ?? '-')
                    ->fontFamily('mono')
                    ->searchable(query: fn (Builder $query, string $search) => strlen(BlindIndex::angka($search)) === 16
                        ? $query->whereHas('pemohon', fn (Builder $p) => $p->withoutGlobalScopes()->where('nik_hmac', BlindIndex::nik($search)))
                        : $query),
                TextColumn::make('desa')
                    ->label('Desa/kelurahan')
                    ->state(fn (User $r) => self::pemohon($r)?->desaKelurahan->nama ?? '-')
                    ->description(fn (User $r) => self::pemohon($r) ? 'Kec. '.self::pemohon($r)->desaKelurahan->kecamatan->nama : null),
                TextColumn::make('program')
                    ->label('Program')
                    ->state(fn (User $r) => self::pemohon($r)?->program->label() ?? '-')
                    ->badge()
                    ->color('gray'),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->formatStateUsing(fn (StatusAkun $state) => $state->label())
                    ->color(fn (StatusAkun $state) => match ($state) {
                        StatusAkun::Terverifikasi => 'success',
                        StatusAkun::MenungguOtp, StatusAkun::MenungguVerifikasi => 'warning',
                        StatusAkun::PerluPerbaikan, StatusAkun::Ditolak => 'danger',
                        default => 'gray',
                    }),
                TextColumn::make('created_at')->label('Terdaftar')->date('j M Y')->sortable(),
                TextColumn::make('last_login_at')
                    ->label('Login terakhir')
                    ->formatStateUsing(fn ($state) => $state instanceof CarbonInterface ? $state->diffForHumans() : 'Belum pernah')
                    ->default('Belum pernah')
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('program')
                    ->label('Program')
                    ->options(ProgramInsentif::opsi())
                    ->query(fn (Builder $query, array $data) => filled($data['value'] ?? null)
                        ? $query->whereHas('pemohon', fn (Builder $p) => $p->withoutGlobalScopes()->where('program', $data['value']))
                        : $query),
                SelectFilter::make('kecamatan')
                    ->label('Kecamatan')
                    ->options(fn () => Kecamatan::orderBy('nama')->pluck('nama', 'id')->all())
                    ->searchable()
                    ->query(fn (Builder $query, array $data) => filled($data['value'] ?? null)
                        ? $query->whereHas('pemohon', fn (Builder $p) => $p->withoutGlobalScopes()->whereHas('desaKelurahan', fn (Builder $d) => $d->where('kecamatan_id', $data['value'])))
                        : $query),
            ])
            ->recordActions([
                ViewAction::make(),
                self::aksiKirimUlangOtp(),
                self::aksiUbahKontak(),
                self::aksiAturUlangSandi(),
                self::aksiCabutSesi(),
                self::aksiNonaktifkan(),
                self::aksiAktifkanKembali(),
                self::aksiHapusMenungguOtp(),
            ]);
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Data diri')->columns(2)->schema([
                TextEntry::make('name')->label('Nama'),
                TextEntry::make('status')->label('Status')->badge()->formatStateUsing(fn (StatusAkun $state) => $state->label()),
                TextEntry::make('nik')->label('NIK')->state(fn (User $record) => self::pemohon($record)?->nikTersamar() ?? '-'),
                TextEntry::make('kk')->label('Nomor KK')->state(fn (User $record) => self::pemohon($record)?->kkTersamar() ?? 'Belum diisi'),
                TextEntry::make('email')->label('Surel'),
                TextEntry::make('no_ponsel')->label('Nomor ponsel')->default('-'),
                TextEntry::make('desa')->label('Desa/kelurahan domisili')->state(fn (User $record) => ($p = self::pemohon($record)) ? $p->desaKelurahan->nama.', Kec. '.$p->desaKelurahan->kecamatan->nama : '-'),
                TextEntry::make('program')->label('Program')->state(fn (User $record) => self::pemohon($record)?->program->label() ?? '-'),
                TextEntry::make('created_at')->label('Terdaftar')->dateTime('j M Y H:i'),
                TextEntry::make('last_login_at')->label('Login terakhir')->state(fn (User $record) => $record->last_login_at instanceof CarbonInterface ? $record->last_login_at->translatedFormat('j M Y H:i') : 'Belum pernah'),
            ]),
            Section::make('Riwayat verifikasi desa/kelurahan')->schema([
                TextEntry::make('riwayat_verifikasi')
                    ->hiddenLabel()
                    ->state(fn (User $record) => VerifikasiAkun::where('user_id', $record->id)->latest('id')->get()
                        ->map(fn (VerifikasiAkun $v) => $v->created_at?->format('j M Y H:i').' - '.(StatusAkun::tryFrom($v->keputusan)?->label() ?? $v->keputusan).($v->catatan ? ': '.$v->catatan : ''))
                        ->all() ?: ['Belum ada keputusan.'])
                    ->listWithLineBreaks()
                    ->bulleted(),
            ]),
            Section::make('Usulan')->schema([
                TextEntry::make('usulan')
                    ->hiddenLabel()
                    ->state(fn (User $record) => Usulan::withoutGlobalScopes()->where('user_id', $record->id)->with('tahunAnggaran')->get()
                        ->sortByDesc(fn (Usulan $u) => $u->tahunAnggaran->tahun)
                        ->map(fn (Usulan $u) => 'Tahun '.$u->tahunAnggaran->tahun.': '.$u->status->label().($u->nomor ? ' ('.$u->nomor.')' : ''))
                        ->values()->all() ?: ['Belum ada usulan.'])
                    ->listWithLineBreaks()
                    ->bulleted(),
            ]),
        ]);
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

    public static function aksiKirimUlangOtp(): Action
    {
        return Action::make('kirim_ulang_otp')
            ->label('Kirim ulang kode OTP')
            ->icon(Heroicon::OutlinedEnvelope)
            ->visible(fn (User $r) => $r->status === StatusAkun::MenungguOtp)
            ->authorize('update')
            ->action(fn (User $record) => self::coba(function () use ($record) {
                app(KelolaOtp::class)->kirim($record);
                app(CatatAudit::class)->jalankan('akun.kirim_ulang_otp', $record, null, null, auth()->id());
            }, 'Kode OTP dikirim ulang'));
    }

    public static function aksiUbahKontak(): Action
    {
        return Action::make('ubah_kontak')
            ->label('Ubah surel/ponsel')
            ->icon(Heroicon::OutlinedPencilSquare)
            ->authorize('update')
            ->modalDescription('Bila akun masih menunggu OTP, kode baru dikirim ke surel yang baru.')
            ->fillForm(fn (User $r) => ['email' => $r->email, 'no_ponsel' => $r->no_ponsel])
            ->schema([
                TextInput::make('email')->label('Surel')->email()->required()->maxLength(255),
                TextInput::make('no_ponsel')->label('Nomor ponsel')->tel()->maxLength(20)->helperText('Opsional. 9 sampai 15 digit.'),
            ])
            ->action(fn (User $record, array $data) => self::coba(function () use ($record, $data) {
                $surelLama = $record->email;
                $ponsel = filled($data['no_ponsel'] ?? null) ? BlindIndex::normalPonsel((string) $data['no_ponsel']) : null;
                app(UbahDataAkun::class)->jalankan($record, ['nama' => $record->name, 'email' => $data['email'], 'no_ponsel' => $ponsel], auth()->user());

                if ($record->status === StatusAkun::MenungguOtp && $record->email !== $surelLama) {
                    app(KelolaOtp::class)->kirim($record);
                }
            }, 'Kontak diperbarui'));
    }

    public static function aksiAturUlangSandi(): Action
    {
        return Action::make('atur_ulang_sandi')
            ->label('Kirim tautan atur ulang sandi')
            ->icon(Heroicon::OutlinedKey)
            ->visible(fn (User $r) => $r->status->bolehAturUlangSandi())
            ->authorize('update')
            ->requiresConfirmation()
            ->modalDescription('Tautan atur ulang kata sandi dikirim ke surel pemohon.')
            ->action(fn (User $record) => self::coba(fn () => app(MintaAturUlangSandi::class)->jalankan($record->email), 'Tautan atur ulang sandi dikirim'));
    }

    public static function aksiCabutSesi(): Action
    {
        return Action::make('cabut_sesi')
            ->label('Cabut sesi login')
            ->icon(Heroicon::OutlinedArrowRightStartOnRectangle)
            ->authorize('update')
            ->requiresConfirmation()
            ->modalDescription('Pemohon keluar dari semua perangkat dan harus masuk lagi.')
            ->action(fn (User $record) => self::coba(function () use ($record) {
                app(CabutSesi::class)->jalankan($record);
                app(CatatAudit::class)->jalankan('akun.cabut_sesi', $record, null, null, auth()->id());
            }, 'Sesi dicabut'));
    }

    public static function aksiNonaktifkan(): Action
    {
        return Action::make('nonaktifkan')
            ->label('Nonaktifkan')
            ->icon(Heroicon::OutlinedNoSymbol)
            ->color('danger')
            ->visible(fn (User $r) => $r->status !== StatusAkun::Nonaktif)
            ->authorize('nonaktifkan')
            ->requiresConfirmation()
            ->modalDescription('Akun tidak dihapus. Sesi akun ini dicabut dan pemohon tidak dapat masuk lagi.')
            ->schema([Textarea::make('alasan')->label('Alasan penonaktifan')->required()->minLength(5)->maxLength(500)->rows(3)
                ->helperText('Dicatat di audit. Contoh: akun ganda atau data palsu.')])
            ->action(fn (User $record, array $data) => self::coba(fn () => app(NonaktifkanAkun::class)->jalankan($record, auth()->user(), $data['alasan']), 'Akun dinonaktifkan'));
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

    public static function aksiHapusMenungguOtp(): Action
    {
        return Action::make('hapus_menunggu_otp')
            ->label('Hapus akun')
            ->icon(Heroicon::OutlinedTrash)
            ->color('danger')
            ->visible(fn (User $r) => $r->status === StatusAkun::MenungguOtp)
            ->authorize('hapusMenungguOtp')
            ->requiresConfirmation()
            ->modalHeading('Hapus akun yang belum memverifikasi kontak?')
            ->modalDescription('Akun, data pendaftaran, dan foto KTP-el dihapus permanen. Pemohon dapat mendaftar ulang dengan NIK, surel, dan nomor ponsel yang sama.')
            ->action(function (User $record, mixed $livewire) {
                try {
                    app(HapusAkunMenungguOtp::class)->jalankan($record, auth()->user());
                } catch (DomainException $e) {
                    Notification::make()->title('Tidak dapat diproses')->body($e->getMessage())->danger()->send();

                    return;
                }

                Notification::make()->title('Akun dihapus')->success()->send();

                if ($livewire instanceof ViewAkunPemohon) {
                    $livewire->redirect(self::getUrl('index'));
                }
            });
    }

    public static function getPages(): array
    {
        return [
            'index' => ListAkunPemohon::route('/'),
            'view' => ViewAkunPemohon::route('/{record}'),
        ];
    }
}
