<?php

namespace App\Support;

/**
 * Builds the site's whole colour system from the two colours chosen in
 * Admin → Settings (theme_color_1 = primary, theme_color_2 = accent).
 *
 * Every shade the CSS needs (dark/hover variants, light tints, borders, the
 * gold used for text, the text colour placed on gold) is derived here, and
 * nudged lighter or darker only when needed to keep WCAG AA contrast. The
 * result is emitted as CSS custom properties that override the defaults in
 * public/meuc-design/campus.css (public site) and public/css/app.css (admin).
 * Output is built only from parsed hex digits, so it is safe to print raw.
 */
final class ThemePalette
{
    public const DEFAULT_PRIMARY = '1C3247';
    public const DEFAULT_ACCENT = '9F7029';

    private const WHITE = [255, 255, 255];
    private const BLACK = [0, 0, 0];

    /** @var int[] */
    private array $primary;
    /** @var int[] */
    private array $accent;
    private ?array $tokens = null;

    public function __construct(?string $primary, ?string $accent)
    {
        $this->primary = self::parse($primary) ?? self::parse(self::DEFAULT_PRIMARY);
        $this->accent = self::parse($accent) ?? self::parse(self::DEFAULT_ACCENT);
    }

    public static function fromSettings($setting): self
    {
        return new self($setting->theme_color_1 ?? null, $setting->theme_color_2 ?? null);
    }

    /** Accepts "1C3247", "#1C3247" or "#abc"; anything else is rejected. */
    public static function parse(?string $value): ?array
    {
        $hex = ltrim(trim((string) $value), '#');
        if (preg_match('/^[0-9a-fA-F]{3}$/', $hex)) {
            $hex = $hex[0].$hex[0].$hex[1].$hex[1].$hex[2].$hex[2];
        }
        if (!preg_match('/^[0-9a-fA-F]{6}$/', $hex)) {
            return null;
        }

        return [hexdec(substr($hex, 0, 2)), hexdec(substr($hex, 2, 2)), hexdec(substr($hex, 4, 2))];
    }

    /** All derived colours, keyed by role. Values are [r, g, b]. */
    public function tokens(): array
    {
        if ($this->tokens !== null) {
            return $this->tokens;
        }

        // Primary: header, buttons, headings. Kept dark enough for white text and light-grey captions on it.
        $ink = self::darkenUntil($this->primary, self::WHITE, 8.0);
        $ink900 = self::mix($ink, self::BLACK, .30);
        $ink800 = self::mix($ink, self::BLACK, .15);
        $ink700 = self::darkenUntil(self::shiftLightness($ink, .14, 1.1), self::WHITE, 5.5);
        $paper = self::tint($ink, .965, .3);

        // Accent: fills, markers and text on the primary colour. Lightened only if it would be unreadable on it.
        $accent = self::contrast($this->accent, $ink) >= 4.5 ? $this->accent : self::lightenUntil($this->accent, $ink, 4.5);
        $onAccent = self::contrast($accent, $ink900) >= self::contrast($accent, self::WHITE) ? $ink900 : self::WHITE;

        return $this->tokens = [
            'ink' => $ink,
            'ink-900' => $ink900,
            'ink-800' => $ink800,
            'ink-700' => $ink700,
            'ink-500' => self::darkenUntil(self::shiftLightness($ink, .24), self::WHITE, 4.6),
            'shade' => self::mix($ink, self::BLACK, .5),
            'blue-tint' => self::tint($ink, .94, .5),
            'blue-tint-strong' => self::tint($ink, .9, .45),
            'blue-line' => self::tint($ink, .85, .4),
            'paper' => $paper,
            'stone' => self::tint($ink, .93, .3),
            'rule' => self::tint($ink, .885, .25),
            'zebra' => self::tint($ink, .98, .3),
            'field' => self::darkenUntil(self::mix($ink, self::WHITE, .55), self::WHITE, 3.2),
            'placeholder' => self::darkenUntil(self::mix($ink, self::WHITE, .5), self::WHITE, 4.6),
            'muted' => self::darkenUntil(self::mix($ink, self::WHITE, .42), $paper, 4.8),
            'text' => self::darkenUntil(self::mix($ink900, self::WHITE, .14), self::WHITE, 10.0),
            'accent' => $accent,
            'accent-hover' => self::shiftLightness($accent, .07),
            'accent-active' => self::shiftLightness($accent, -.06),
            'accent-soft' => self::tint($this->accent, .9, .6),
            'accent-tint' => self::tint($this->accent, .96, .6),
            'accent-text' => self::darkenUntil($this->accent, $paper, 4.6),
            'on-accent' => $onAccent,
        ];
    }

    /** CSS custom properties for the public site (campus.css names). */
    public function frontCss(): string
    {
        $t = $this->tokens();
        $vars = [
            '--meuc-ink' => $t['ink'], '--meuc-ink-900' => $t['ink-900'], '--meuc-ink-800' => $t['ink-800'], '--meuc-ink-700' => $t['ink-700'],
            '--meuc-gold' => $t['accent-text'], '--meuc-light-gold' => $t['accent'], '--meuc-light-gold-hover' => $t['accent-hover'],
            '--meuc-light-gold-active' => $t['accent-active'], '--meuc-gold-soft' => $t['accent-soft'], '--meuc-gold-tint' => $t['accent-tint'],
            '--meuc-on-accent' => $t['on-accent'], '--meuc-blue-tint' => $t['blue-tint'], '--meuc-paper' => $t['paper'],
            '--meuc-stone' => $t['stone'], '--meuc-rule' => $t['rule'], '--meuc-zebra' => $t['zebra'], '--meuc-field' => $t['field'],
            '--meuc-placeholder' => $t['placeholder'], '--meuc-muted' => $t['muted'], '--meuc-text' => $t['text'],
        ];
        $rgb = ['--meuc-ink-900-rgb' => $t['ink-900'], '--meuc-ink-700-rgb' => $t['ink-700'], '--meuc-accent-rgb' => $t['accent'], '--meuc-shade-rgb' => $t['shade']];

        return self::declarations($vars, $rgb);
    }

    /** CSS custom properties for the admin panel (app.css names). */
    public function adminCss(): string
    {
        $t = $this->tokens();
        $vars = [
            '--adm-ink' => $t['ink'], '--adm-ink-900' => $t['ink-900'], '--adm-ink-700' => $t['ink-700'], '--adm-ink-500' => $t['ink-500'],
            '--adm-gold' => $t['accent-text'], '--adm-light-gold' => $t['accent'], '--adm-light-gold-hover' => $t['accent-hover'],
            '--adm-on-accent' => $t['on-accent'], '--adm-blue-tint' => $t['blue-tint'], '--adm-blue-tint-strong' => $t['blue-tint-strong'],
            '--adm-blue-line' => $t['blue-line'], '--adm-paper' => $t['paper'], '--adm-rule' => $t['rule'], '--adm-zebra' => $t['zebra'],
            '--adm-field' => $t['field'], '--adm-placeholder' => $t['placeholder'], '--adm-muted' => $t['muted'], '--adm-text' => $t['text'],
        ];
        $rgb = ['--adm-ink-900-rgb' => $t['ink-900'], '--adm-ink-700-rgb' => $t['ink-700'], '--adm-accent-rgb' => $t['accent']];

        return self::declarations($vars, $rgb);
    }

    private static function declarations(array $vars, array $rgb): string
    {
        $css = ':root{';
        foreach ($vars as $name => $color) {
            $css .= $name.':'.self::hex($color).';';
        }
        foreach ($rgb as $name => $color) {
            $css .= $name.':'.implode(' ', $color).';';
        }

        return $css.'}';
    }

    public static function hex(array $c): string
    {
        return sprintf('#%02x%02x%02x', ...$c);
    }

    private static function mix(array $a, array $b, float $t): array
    {
        return array_map(fn ($x, $y) => (int) round($x + ($y - $x) * $t), $a, $b);
    }

    private static function luminance(array $c): float
    {
        [$r, $g, $b] = array_map(function ($v) {
            $v /= 255;

            return $v <= 0.03928 ? $v / 12.92 : (($v + 0.055) / 1.055) ** 2.4;
        }, $c);

        return 0.2126 * $r + 0.7152 * $g + 0.0722 * $b;
    }

    public static function contrast(array $a, array $b): float
    {
        $la = self::luminance($a);
        $lb = self::luminance($b);

        return (max($la, $lb) + 0.05) / (min($la, $lb) + 0.05);
    }

    /** Lowers HSL lightness (hue and saturation kept) until the contrast target is met. */
    private static function darkenUntil(array $c, array $background, float $ratio): array
    {
        return self::lightnessUntil($c, -1, $background, $ratio);
    }

    /** Raises HSL lightness (hue and saturation kept) until the contrast target is met. */
    private static function lightenUntil(array $c, array $background, float $ratio): array
    {
        return self::lightnessUntil($c, 1, $background, $ratio);
    }

    private static function lightnessUntil(array $c, int $direction, array $background, float $ratio): array
    {
        [$h, $s, $l] = self::toHsl($c);
        for ($i = 0; $i <= 100; $i++) {
            $candidate = self::fromHsl($h, $s, max(0, min(1, $l + $direction * $i / 100)));
            if (self::contrast($candidate, $background) >= $ratio) {
                return $candidate;
            }
        }

        return $direction > 0 ? self::WHITE : self::BLACK;
    }

    /** A pale tint that keeps the colour's hue: fixed lightness, saturation capped. */
    private static function tint(array $c, float $lightness, float $maxSaturation): array
    {
        [$h, $s] = self::toHsl($c);

        return self::fromHsl($h, min($s, $maxSaturation), $lightness);
    }

    private static function shiftLightness(array $c, float $delta, float $saturation = 1.0): array
    {
        [$h, $s, $l] = self::toHsl($c);

        return self::fromHsl($h, min(1, $s * $saturation), max(0, min(.95, $l + $delta)));
    }

    private static function toHsl(array $c): array
    {
        [$r, $g, $b] = array_map(fn ($v) => $v / 255, $c);
        $max = max($r, $g, $b);
        $min = min($r, $g, $b);
        $l = ($max + $min) / 2;
        if ($max === $min) {
            return [0.0, 0.0, $l];
        }
        $d = $max - $min;
        $s = $l > .5 ? $d / (2 - $max - $min) : $d / ($max + $min);
        $h = match ($max) {
            $r => (($g - $b) / $d + ($g < $b ? 6 : 0)),
            $g => (($b - $r) / $d + 2),
            default => (($r - $g) / $d + 4),
        };

        return [$h / 6, $s, $l];
    }

    private static function fromHsl(float $h, float $s, float $l): array
    {
        if ($s == 0.0) {
            $v = (int) round($l * 255);

            return [$v, $v, $v];
        }
        $q = $l < .5 ? $l * (1 + $s) : $l + $s - $l * $s;
        $p = 2 * $l - $q;
        $channel = function (float $t) use ($p, $q): int {
            if ($t < 0) { $t += 1; }
            if ($t > 1) { $t -= 1; }
            $v = match (true) {
                $t < 1 / 6 => $p + ($q - $p) * 6 * $t,
                $t < 1 / 2 => $q,
                $t < 2 / 3 => $p + ($q - $p) * (2 / 3 - $t) * 6,
                default => $p,
            };

            return (int) round($v * 255);
        };

        return [$channel($h + 1 / 3), $channel($h), $channel($h - 1 / 3)];
    }
}
