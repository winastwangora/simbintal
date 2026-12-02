<?php

namespace App\Modules\Konten\Filament\Resources\KontenResource\RelationManagers;

use App\Modules\Konten\Actions\PulihkanVersiKonten;
use App\Modules\Konten\Models\Konten;
use App\Modules\Konten\Models\KontenVersi;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class VersiRelationManager extends RelationManager
{
    protected static string $relationship = 'versi';

    protected static ?string $title = 'Riwayat versi';

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('judul')
            ->columns([
                TextColumn::make('created_at')->label('Waktu')->dateTime('j M Y H:i:s'),
                TextColumn::make('judul')->label('Judul')->limit(50),
            ])
            ->recordActions([
                Action::make('pulihkan')
                    ->label('Pulihkan')
                    ->requiresConfirmation()
                    ->modalDescription('Pemulihan membuat versi baru; riwayat tidak ditimpa.')
                    ->authorize(fn () => auth()->user()?->can('update', $this->getOwnerRecord()) ?? false)
                    ->action(function (KontenVersi $record) {
                        /** @var Konten $konten */
                        $konten = $this->getOwnerRecord();
                        app(PulihkanVersiKonten::class)->jalankan($konten, $record, auth()->id());
                        Notification::make()->title('Versi dipulihkan')->success()->send();
                    }),
            ]);
    }
}
