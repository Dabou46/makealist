<?php

// Petites aides d'affichage reprises de la version familiale (legacy/app/lib/core.php).

if (! function_exists('eur')) {
    /** 49.9 → « 49,90 € », 20 → « 20 € ». Tous les montants sont en euros. */
    function eur(mixed $value): string
    {
        if ($value === null || $value === '') {
            return '';
        }
        $v = (float) $value;
        $decimals = abs($v - round($v)) < 0.005 ? 0 : 2;

        return number_format($v, $decimals, ',', "\u{202f}")."\u{a0}€";
    }
}

if (! function_exists('parse_price')) {
    /** « 49,90 € » → 49.9 ; null si ce n'est pas un montant valable. */
    function parse_price(mixed $raw): ?float
    {
        $s = str_replace([' ', "\u{a0}", "\u{202f}", '€'], '', trim((string) $raw));
        $s = str_replace(',', '.', $s);
        if ($s === '' || ! is_numeric($s)) {
            return null;
        }
        $v = round((float) $s, 2);

        return $v >= 0 && $v < 1000000 ? $v : null;
    }
}

if (! function_exists('clean_url')) {
    /** Ajoute https:// si besoin ; null si le lien n'est pas valable. */
    function clean_url(mixed $raw): ?string
    {
        $u = trim((string) $raw);
        if ($u === '') {
            return null;
        }
        if (! preg_match('~^https?://~i', $u)) {
            $u = 'https://'.$u;
        }

        return filter_var($u, FILTER_VALIDATE_URL) && mb_strlen($u) <= 2000 ? $u : null;
    }
}

if (! function_exists('date_fr')) {
    /** 2027-12-01 → « 1er décembre 2027 ». */
    function date_fr(\DateTimeInterface|string $date): string
    {
        $months = ['janvier', 'février', 'mars', 'avril', 'mai', 'juin', 'juillet', 'août', 'septembre', 'octobre', 'novembre', 'décembre'];
        $t = $date instanceof \DateTimeInterface ? $date->getTimestamp() : strtotime($date);
        $day = (int) date('j', $t);

        return ($day === 1 ? '1er' : $day).' '.$months[(int) date('n', $t) - 1].' '.date('Y', $t);
    }
}

if (! function_exists('days_until')) {
    function days_until(\DateTimeInterface|string $date): int
    {
        $d = $date instanceof \DateTimeInterface ? $date->format('Y-m-d') : $date;

        return (int) round((strtotime($d) - strtotime(date('Y-m-d'))) / 86400);
    }
}

if (! function_exists('initial')) {
    function initial(?string $name): string
    {
        return mb_strtoupper(mb_substr((string) $name, 0, 1));
    }
}

if (! function_exists('plural')) {
    /** plural(3, 'envie') → « 3 envies ». */
    function plural(int $n, string $word, ?string $pluralWord = null): string
    {
        return $n.' '.($n > 1 ? ($pluralWord ?? $word.'s') : $word);
    }
}

if (! function_exists('icon')) {
    /** Petites icônes au trait, dans la couleur du texte. */
    function icon(string $name): \Illuminate\Support\HtmlString
    {
        $paths = [
            'gift' => '<rect x="3" y="8" width="18" height="13" rx="2"/><path d="M12 8v13M3 12h18M12 8c-1.5-3.5-6-4-6-1.5S10 8 12 8zm0 0c1.5-3.5 6-4 6-1.5S14 8 12 8z"/>',
            'external' => '<path d="M14 4h6v6M20 4l-9 9M18 14v5a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1V7a1 1 0 0 1 1-1h5"/>',
            'edit' => '<path d="M4 20h4L19 9l-4-4L4 16v4zM14 6l4 4"/>',
            'trash' => '<path d="M4 7h16M9 7V4h6v3M6 7l1 13h10l1-13"/>',
            'check' => '<path d="M5 12l5 5 9-10"/>',
            'chat' => '<path d="M4 5h16v11H10l-6 4V5z"/><path d="M8 9.5h8M8 12.5h5"/>',
            'users' => '<circle cx="9" cy="8" r="3.5"/><path d="M2.5 20c.5-3.5 3-5.5 6.5-5.5s6 2 6.5 5.5M16 4.8a3.5 3.5 0 0 1 0 6.4M18 14.8c2 .7 3.2 2.5 3.5 5.2"/>',
            'plus' => '<path d="M12 5v14M5 12h14"/>',
            'calendar' => '<rect x="3.5" y="5" width="17" height="15" rx="2"/><path d="M3.5 10h17M8 3v4M16 3v4"/>',
        ];

        return new \Illuminate\Support\HtmlString(
            '<svg class="ico" viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'
            .($paths[$name] ?? '').'</svg>'
        );
    }
}
