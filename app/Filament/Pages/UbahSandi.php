<?php

namespace App\Filament\Pages;

use App\Models\User;
use App\Modules\Akun\Actions\UbahSandi as AksiUbahSandi;
use Filament\Actions\Action;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Schema;
use Illuminate\Validation\ValidationException;

/**
 * @property-read Schema $form
 */
class UbahSandi extends Page
{
    protected static ?string $slug = 'ubah-sandi';

    protected static ?string $title = 'Ubah kata sandi';

    protected static bool $shouldRegisterNavigation = false;

    /** @var array<string, mixed>|null */
    public ?array $data = [];

    public function mount(): void
    {
        $this->form->fill();
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->components([
                TextInput::make('sandi_lama')->label('Kata sandi lama')->password()->revealable()->autocomplete('current-password')->required(),
                TextInput::make('sandi')->label('Kata sandi baru')->password()->revealable()->autocomplete('new-password')->required()
                    ->helperText('Minimal '.config('simbintal.sandi.panjang_min').' karakter dengan huruf besar, huruf kecil, dan angka. Sesi di perangkat lain akan keluar.'),
                TextInput::make('sandi_confirmation')->label('Ulangi kata sandi baru')->password()->revealable()->autocomplete('new-password')->required(),
            ]);
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            Form::make([EmbeddedSchema::make('form')])
                ->id('form')
                ->livewireSubmitHandler('simpan')
                ->footer([Actions::make([Action::make('simpan')->label('Simpan kata sandi')->submit('simpan')])]),
        ]);
    }

    public function simpan(): void
    {
        $data = $this->form->getState();
        /** @var User $user */
        $user = auth()->user();

        try {
            app(AksiUbahSandi::class)->jalankan($user, (string) $data['sandi_lama'], (string) $data['sandi'], (string) $data['sandi_confirmation']);
        } catch (ValidationException $e) {
            throw ValidationException::withMessages(collect($e->errors())->mapWithKeys(fn (array $pesan, string $kolom) => ['data.'.$kolom => $pesan])->all());
        }

        $this->form->fill();
        Notification::make()->title('Kata sandi diperbarui')->body('Sesi di perangkat lain sudah keluar.')->success()->send();
    }
}
