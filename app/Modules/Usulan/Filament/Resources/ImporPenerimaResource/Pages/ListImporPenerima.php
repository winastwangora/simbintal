<?php

namespace App\Modules\Usulan\Filament\Resources\ImporPenerimaResource\Pages;

use App\Modules\Usulan\Filament\Resources\ImporPenerimaResource;
use App\Modules\Usulan\Impor\TemplatPenerima;
use App\Modules\Usulan\Jobs\ImporPenerimaJob;
use App\Modules\Usulan\Models\ImporPenerima;
use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;

class ListImporPenerima extends ListRecords
{
    protected static string $resource = ImporPenerimaResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('templat')
                ->label('Unduh templat XLSX')
                ->icon('heroicon-o-document-arrow-down')
                ->color('gray')
                ->authorize('viewAny', ImporPenerima::class)
                ->action(fn () => response()->streamDownload(
                    fn () => print (app(TemplatPenerima::class)->buat()),
                    'templat-impor-penerima.xlsx',
                    ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'],
                )),
            Action::make('impor')
                ->label('Impor berkas')
                ->icon('heroicon-o-arrow-up-tray')
                ->authorize('create', ImporPenerima::class)
                ->modalDescription('Data penerima diperbarui per tahun, program, dan NIK. Baris bermasalah dilaporkan sebagai anomali dan tidak dimuat. Proses berjalan di latar belakang.')
                ->schema([
                    FileUpload::make('berkas')
                        ->label('Berkas XLSX atau CSV')
                        ->disk('local')
                        ->directory('impor-penerima')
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
                    $impor = ImporPenerima::create([
                        'nama_berkas' => mb_substr(basename((string) ($data['nama_asli'] ?? $path)), 0, 255),
                        'path' => $path, 'status' => 'menunggu', 'dibuat_oleh' => auth()->id(),
                    ]);
                    ImporPenerimaJob::dispatch($impor);

                    Notification::make()->title('Impor dimulai')->body('Hasilnya tampil di tabel setelah selesai diproses.')->success()->send();
                }),
        ];
    }
}
