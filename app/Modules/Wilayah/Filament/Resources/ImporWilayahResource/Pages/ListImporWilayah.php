<?php

namespace App\Modules\Wilayah\Filament\Resources\ImporWilayahResource\Pages;

use App\Modules\Wilayah\Filament\Resources\ImporWilayahResource;
use App\Modules\Wilayah\Impor\MulaiImporWilayah;
use App\Modules\Wilayah\Impor\TemplatWilayah;
use App\Modules\Wilayah\Models\ImporWilayah;
use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;

class ListImporWilayah extends ListRecords
{
    protected static string $resource = ImporWilayahResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('templat')
                ->label('Unduh templat XLSX')
                ->icon('heroicon-o-document-arrow-down')
                ->color('gray')
                ->authorize('viewAny', ImporWilayah::class)
                ->action(fn () => response()->streamDownload(
                    fn () => print (app(TemplatWilayah::class)->buat()),
                    'templat-impor-wilayah.xlsx',
                    ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'],
                )),
            Action::make('impor')
                ->label('Impor berkas')
                ->icon('heroicon-o-arrow-up-tray')
                ->authorize('create', ImporWilayah::class)
                ->modalDescription('Data diperbarui berdasarkan kode Kemendagri. Wilayah yang tidak ada di berkas tidak dihapus. Proses berjalan di latar belakang.')
                ->schema([
                    FileUpload::make('berkas')
                        ->label('Berkas XLSX atau CSV')
                        ->disk('local')
                        ->directory('impor-wilayah')
                        ->acceptedFileTypes([
                            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                            'text/csv', 'text/plain', 'application/csv', 'application/vnd.ms-excel',
                        ])
                        ->maxSize(5120)
                        ->storeFileNamesIn('nama_asli')
                        ->required(),
                ])
                ->action(function (array $data) {
                    $path = (string) $data['berkas'];
                    $nama = (string) ($data['nama_asli'] ?? basename($path));
                    app(MulaiImporWilayah::class)->jalankan($path, $nama, auth()->id());

                    Notification::make()->title('Impor dimulai')->body('Hasilnya tampil di tabel setelah selesai diproses.')->success()->send();
                }),
        ];
    }
}
