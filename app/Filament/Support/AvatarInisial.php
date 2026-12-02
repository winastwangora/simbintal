<?php

namespace App\Filament\Support;

use Filament\AvatarProviders\Contracts\AvatarProvider;
use Filament\Facades\Filament;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/**
 * Avatar inisial yang dibuat lokal (SVG data URI). Pengganti UiAvatarsProvider bawaan Filament yang
 * mengirim nama pengguna ke layanan pihak ketiga (ui-avatars.com).
 */
class AvatarInisial implements AvatarProvider
{
    public function get(Model $record): string
    {
        $nama = (string) Filament::getNameForDefaultAvatar($record);
        $inisial = Str::of($nama)->trim()->explode(' ')->filter()->take(2)->map(fn (string $k) => mb_strtoupper(mb_substr($k, 0, 1)))->implode('');
        $inisial = htmlspecialchars($inisial !== '' ? $inisial : '?', ENT_QUOTES | ENT_XML1);

        $svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 64 64"><rect width="64" height="64" fill="#1c6e2a"/>'
            .'<text x="32" y="41" font-family="Inter Variable,Arial,sans-serif" font-size="26" font-weight="700" fill="#ffffff" text-anchor="middle">'.$inisial.'</text></svg>';

        return 'data:image/svg+xml;base64,'.base64_encode($svg);
    }
}
