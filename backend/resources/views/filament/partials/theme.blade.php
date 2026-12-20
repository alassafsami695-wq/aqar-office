@php
    $normalize = static function (?string $value, string $fallback): string {
        $value = trim((string) $value);

        return preg_match('/^#[0-9a-fA-F]{6}$/', $value) === 1 ? strtolower($value) : $fallback;
    };

    $hexToRgb = static function (string $hex): array {
        $hex = ltrim($hex, '#');

        return [hexdec(substr($hex, 0, 2)), hexdec(substr($hex, 2, 2)), hexdec(substr($hex, 4, 2))];
    };

    $rgbString = static function (string $hex) use ($hexToRgb): string {
        return implode(' ', $hexToRgb($hex));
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

    $primaryRgb = $rgbString($primary);
    $accentRgb = $rgbString($accent);

    $primaryLight = $mix($primary, '#ffffff', 0.60);
    $primaryLighter = $mix($primary, '#ffffff', 0.80);
    $primaryLightRgb = $rgbString($primaryLight);

    $primaryDarkMode = $mix($primary, '#ffffff', 0.58);

    // تدرّجات مستوحاة من هوية المكتب لبطاقات الإحصائيات والرسوم البيانية
    $tones = [
        1 => $primary,
        2 => $mix($accent, '#000000', 0.28),
        3 => $mix($primary, '#ffffff', 0.42),
        4 => $mix($primary, $accent, 0.55),
    ];

    $tonesDark = [
        1 => $mix($primary, '#ffffff', 0.56),
        2 => $mix($accent, '#ffffff', 0.16),
        3 => $mix($primary, '#ffffff', 0.68),
        4 => $mix($accent, '#ffffff', 0.42),
    ];

    // ألوان الخطوط المصغّرة (Sparklines) داخل بطاقات الإحصائيات
    $tonesChart = [1 => $primary, 2 => $mix($accent, '#000000', 0.28), 3 => $mix($primary, '#ffffff', 0.42), 4 => $mix($primary, $accent, 0.55)];

    $tonesChartDark = [
        1 => $mix($primary, '#8fa3ff', 0.46),
        2 => $mix($accent, '#ffffff', 0.06),
        3 => $mix($primary, '#ffffff', 0.56),
        4 => $mix($accent, '#ffffff', 0.16),
    ];

    $cssPath = public_path('css/filament/admin/brand.css');
    $version = is_file($cssPath) ? filemtime($cssPath) : time();
@endphp

<style>
    :root {
        --aq-primary: {{ $primary }};
        --aq-primary-rgb: {{ $primaryRgb }};
        --aq-primary-dark: {{ $mix($primary, '#000000', 0.22) }};
        --aq-primary-darker: {{ $mix($primary, '#000000', 0.42) }};
        --aq-primary-light: {{ $primaryLight }};
        --aq-primary-lighter: {{ $primaryLighter }};
        --aq-primary-light-rgb: {{ $primaryLightRgb }};
        --aq-primary-soft: {{ $mix($primary, '#ffffff', 0.92) }};
        --aq-primary-tint: {{ $mix($primary, '#ffffff', 0.84) }};

        --aq-accent: {{ $accent }};
        --aq-accent-rgb: {{ $accentRgb }};
        --aq-accent-dark: {{ $mix($accent, '#000000', 0.22) }};
        --aq-accent-deep: {{ $mix($accent, '#000000', 0.34) }};
        --aq-accent-soft: {{ $mix($accent, '#ffffff', 0.88) }};

        @foreach ($tones as $i => $tone)
        --aq-tone-{{ $i }}: {{ $tone }};
        --aq-tone-{{ $i }}-rgb: {{ $rgbString($tone) }};
        --aq-tone-{{ $i }}-chart: {{ $tonesChart[$i] }};
        --aq-tone-{{ $i }}-chart-rgb: {{ $rgbString($tonesChart[$i]) }};
        @endforeach
    }

    /* الوضع الداكن: درجات أفتح من نفس الهوية لتبقى مقروءة على الخلفيات الداكنة */
    html.dark {
        --aq-primary-light: {{ $primaryDarkMode }};
        --aq-primary-lighter: {{ $primaryLighter }};
        --aq-primary-light-rgb: {{ $rgbString($primaryDarkMode) }};
        --aq-primary-soft: rgb({{ $rgbString($primaryDarkMode) }} / 0.12);
        --aq-primary-tint: rgb({{ $rgbString($primaryDarkMode) }} / 0.22);
        --aq-accent-soft: rgb({{ $accentRgb }} / 0.14);

        @foreach ($tonesDark as $i => $tone)
        --aq-tone-{{ $i }}: {{ $tone }};
        --aq-tone-{{ $i }}-rgb: {{ $rgbString($tone) }};
        --aq-tone-{{ $i }}-chart: {{ $tonesChartDark[$i] }};
        --aq-tone-{{ $i }}-chart-rgb: {{ $rgbString($tonesChartDark[$i]) }};
        @endforeach
    }
</style>

<link
    rel="stylesheet"
    href="{{ asset('css/filament/admin/brand.css') }}?v={{ $version }}"
    data-navigate-track
/>
