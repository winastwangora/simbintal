<?php

namespace App\Modules\Audit\Filament\Resources\AuditLogResource\Pages;

use App\Modules\Audit\Filament\Resources\AuditLogResource;
use Filament\Resources\Pages\ListRecords;

class ListAuditLog extends ListRecords
{
    protected static string $resource = AuditLogResource::class;
}
