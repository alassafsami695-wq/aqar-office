@php
    $normalize = static function (?string $value, string $fallback): string {
        $value = trim((string) $value);

        return preg_match('/^#[0-9a-fA-F]{6}$/', $value) === 1 ? strtolower($value) : $fallback;
    };

    $hexToRgb = static function (string $hex): array {
        $hex = ltrim($hex, '#');

        return [hexdec(substr($hex, 0, 2)), hexdec(substr($hex, 2, 2)), hexdec(substr($hex, 4, 2))];
    };

    $mix = static function (string $a, string $b, float $weight) use ($hexToRgb): string {
        [$ar, $ag, $ab] = $hexToRgb($a);
        [$br, $bg, $bb] = $hexToRgb($b);

        $r = (int) round($ar * (1 - $weight) + $br * $weight);
        $g = (int) round($ag * (1 - $weight) + $bg * $weight);
        $bl = (int) round($ab * (1 - $weight) + $bb * $weight);

        return sprintf('#%02x%02x%02x', $r, $g, $bl);
    };

    $primary = $normalize(\App\Support\Settings::get('primary_color', '#0b5d4e'), '#0b5d4e');
    $accent = $normalize(\App\Support\Settings::get('accent_color', '#c8963e'), '#c8963e');

    $primaryRgb = implode(' ', $hexToRgb($primary));
    $accentRgb = implode(' ', $hexToRgb($accent));

    $cssPath = public_path('css/filament/admin/brand.css');
    $version = is_file($cssPath) ? filemtime($cssPath) : time();
@endphp

<style>
    :root {
        --aq-primary: {{ $primary }};
        --aq-primary-rgb: {{ $primaryRgb }};
        --aq-primary-dark: {{ $mix($primary, '#000000', 0.22) }};
        --aq-primary-darker: {{ $mix($primary, '#000000', 0.42) }};
        --aq-primary-soft: {{ $mix($primary, '#ffffff', 0.92) }};
        --aq-primary-tint: {{ $mix($primary, '#ffffff', 0.84) }};

        --aq-accent: {{ $accent }};
        --aq-accent-rgb: {{ $accentRgb }};
        --aq-accent-dark: {{ $mix($accent, '#000000', 0.22) }};
        --aq-accent-soft: {{ $mix($accent, '#ffffff', 0.88) }};

        --aq-ink: #14231f;
        --aq-sand: #f6f4ef;
        --aq-line: rgb(var(--aq-primary-rgb) / 0.10);
    }
</style>

<link
    rel="stylesheet"
    href="{{ asset('css/filament/admin/brand.css') }}?v={{ $version }}"
    data-navigate-track
/>
