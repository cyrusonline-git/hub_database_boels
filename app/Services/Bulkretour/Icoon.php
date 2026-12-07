<?php

namespace App\Services\Bulkretour;

use Illuminate\Support\HtmlString;

/** Kleine lijn-iconen (inline SVG), dezelfde als de oude Bulkretour-app. */
class Icoon
{
    private const PADEN = [
        'chevron' => '<path d="M9 6l6 6-6 6"/>',
        'min' => '<path d="M5 12h14"/>',
        'plus' => '<path d="M12 5v14M5 12h14"/>',
        'check' => '<circle cx="12" cy="12" r="9.5"/><path d="M8 12.5l2.7 2.7L16 9.8"/>',
        'let-op' => '<path d="M12 3.5l9.5 16.5h-19z"/><path d="M12 10v4.5M12 17.5v.01"/>',
        'stuur' => '<path d="M21 3L10 14"/><path d="M21 3l-7 18-4-7-7-4z"/>',
        'x' => '<path d="M6 6l12 12M18 6L6 18"/>',
        'terug' => '<path d="M9 14L4 9l5-5"/><path d="M4 9h10.5a5.5 5.5 0 010 11H11"/>',
    ];

    public static function ic(string $naam): HtmlString
    {
        return new HtmlString('<svg class="ic" viewBox="0 0 24 24" aria-hidden="true">'.(self::PADEN[$naam] ?? '').'</svg>');
    }
}
