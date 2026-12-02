<?php

namespace App\Modules\Konten\Support;

use DOMDocument;
use DOMElement;
use DOMNode;

/**
 * Sanitasi isi CMS (SEC-06) dengan daftar putih tag dan atribut.
 * Pengganti sementara HTML Purifier sampai paket tersedia.
 */
class SanitasiHtml
{
    private const TAG = ['p', 'br', 'strong', 'b', 'em', 'i', 'u', 'ul', 'ol', 'li', 'h2', 'h3', 'h4', 'blockquote',
        'a', 'img', 'table', 'thead', 'tbody', 'tr', 'th', 'td', 'figure', 'figcaption', 'hr', 'span'];

    private const ATRIBUT = ['a' => ['href', 'title'], 'img' => ['src', 'alt', 'width', 'height'], 'th' => ['colspan', 'rowspan'], 'td' => ['colspan', 'rowspan']];

    private const BUANG = ['script', 'style', 'iframe', 'object', 'embed', 'form', 'svg', 'math'];

    public static function bersihkan(?string $html): string
    {
        if ($html === null || trim($html) === '') {
            return '';
        }

        $dom = new DOMDocument;
        libxml_use_internal_errors(true);
        $dom->loadHTML('<?xml encoding="utf-8" ?><div id="akar">'.$html.'</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
        libxml_clear_errors();

        $akar = $dom->getElementById('akar');
        self::telusuri($akar);

        $hasil = '';
        foreach ($akar->childNodes as $anak) {
            $hasil .= $dom->saveHTML($anak);
        }

        return $hasil;
    }

    private static function telusuri(DOMNode $node): void
    {
        foreach (iterator_to_array($node->childNodes) as $anak) {
            if (! $anak instanceof DOMElement) {
                continue;
            }

            $tag = strtolower($anak->tagName);

            if (! in_array($tag, self::TAG, true)) {
                if (in_array($tag, self::BUANG, true)) {
                    $node->removeChild($anak);
                } else {
                    self::telusuri($anak);
                    while ($anak->firstChild) {
                        $node->insertBefore($anak->firstChild, $anak);
                    }
                    $node->removeChild($anak);
                }

                continue;
            }

            foreach (iterator_to_array($anak->attributes) as $atribut) {
                $nama = strtolower($atribut->name);
                $boleh = in_array($nama, self::ATRIBUT[$tag] ?? [], true);

                if ($boleh && in_array($nama, ['href', 'src'], true)) {
                    $boleh = (bool) preg_match('#^(https?://|mailto:|/)#i', trim($atribut->value));
                }

                if (! $boleh) {
                    $anak->removeAttribute($atribut->name);
                }
            }

            if ($tag === 'a' && $anak->hasAttribute('href')) {
                $anak->setAttribute('rel', 'noopener noreferrer');
            }

            self::telusuri($anak);
        }
    }
}
