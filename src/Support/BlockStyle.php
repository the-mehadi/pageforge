<?php

namespace Pageforge\PageBuilder\Support;

class BlockStyle
{
    public static function elementId(array $props, string $type = 'block'): string
    {
        $advanced = is_array($props['advanced'] ?? null) ? $props['advanced'] : [];
        $custom = trim((string) ($advanced['elementId'] ?? ''));

        if ($custom !== '' && preg_match('/^[A-Za-z][A-Za-z0-9_-]{0,63}$/', $custom) === 1) {
            return $custom;
        }

        $id = preg_replace('/[^A-Za-z0-9_-]/', '', (string) ($props['id'] ?? ''));
        $id = substr((string) $id, 0, 64);

        if ($id !== '') {
            return 'pb-'.$id;
        }

        $fallback = strtolower((string) preg_replace('/[^A-Za-z0-9_-]/', '', $type));

        return 'pb-'.($fallback !== '' ? $fallback : 'block');
    }

    public static function cssClass(array $props): string
    {
        $advanced = is_array($props['advanced'] ?? null) ? $props['advanced'] : [];
        $raw = trim((string) ($advanced['cssClass'] ?? ''));

        if ($raw === '') {
            return '';
        }

        $tokens = [];

        foreach (preg_split('/[^A-Za-z0-9_-]+/', $raw) ?: [] as $token) {
            if ($token !== '') {
                $tokens[] = substr($token, 0, 64);
            }
        }

        return implode(' ', array_slice(array_unique($tokens), 0, 5));
    }

    public static function css(array $props, string $type = 'block'): string
    {
        $style = is_array($props['style'] ?? null) ? $props['style'] : [];
        $advanced = is_array($props['advanced'] ?? null) ? $props['advanced'] : [];
        $selector = '#'.self::elementId($props, $type);
        $css = '';

        $base = self::declarations($style);

        if ($base !== []) {
            $css .= $selector.'{'.implode(';', $base).';}';
        }

        $zIndex = self::safeValue($advanced['zIndex'] ?? null);

        if ($zIndex !== '' && preg_match('/^-?\d+$/', $zIndex) === 1) {
            $css .= $selector.'{z-index:'.$zIndex.';}';
        }

        $link = self::safeValue($style['color']['link'] ?? null);
        $hover = self::safeValue($style['color']['hover'] ?? null);

        if ($link !== '') {
            $css .= $selector.' a{color:'.$link.';}';
        }

        if ($hover !== '') {
            $css .= $selector.' a:hover{color:'.$hover.';}';
        }

        foreach (['tablet' => '1024px', 'mobile' => '640px'] as $device => $maxWidth) {
            $override = is_array($style[$device] ?? null) ? $style[$device] : [];
            $declarations = self::declarations($override, true);

            if ($declarations !== []) {
                $css .= '@media (max-width: '.$maxWidth.'){'.$selector.'{'.implode(';', $declarations).';}}';
            }
        }

        $hideMap = [
            'hideDesktop' => '@media (min-width: 1025px)',
            'hideTablet' => '@media (min-width: 641px) and (max-width: 1024px)',
            'hideMobile' => '@media (max-width: 640px)',
        ];

        foreach ($hideMap as $key => $media) {
            if (($advanced[$key] ?? 'no') === 'yes') {
                $css .= $media.'{'.$selector.'{display:none !important;}}';
            }
        }

        return $css;
    }

    public static function designCss(?array $design): string
    {
        $design = is_array($design) ? $design : [];
        $colors = is_array($design['colors'] ?? null) ? $design['colors'] : [];
        $fonts = is_array($design['fonts'] ?? null) ? $design['fonts'] : [];

        $primary = self::safeColor($colors['primary'] ?? null, '#1f5fd1');
        $text = self::safeColor($colors['text'] ?? null, '#1a1a1a');
        $font = self::safeValue($fonts['base'] ?? null, 150);
        $font = $font !== '' ? $font : 'system-ui, -apple-system, "Segoe UI", sans-serif';

        return ':root{--pb-color-primary:'.$primary.';--pb-color-text:'.$text.';--pb-font-base:'.$font.';}';
    }

    private static function declarations(array $style, bool $device = false): array
    {
        $out = [];

        $add = static function (string $property, mixed $value) use (&$out): void {
            $value = self::safeValue($value);

            if ($value !== '') {
                $out[] = $property.':'.$value;
            }
        };

        $spacing = is_array($style['spacing'] ?? null) ? $style['spacing'] : [];
        $add('margin', $spacing['margin'] ?? null);
        $add('padding', $spacing['padding'] ?? null);

        $size = is_array($style['size'] ?? null) ? $style['size'] : [];
        $add('width', $size['width'] ?? null);
        $add('max-width', $size['maxWidth'] ?? null);
        $add('min-height', $size['minHeight'] ?? null);

        $typography = is_array($style['typography'] ?? null) ? $style['typography'] : [];
        $add('font-family', $typography['fontFamily'] ?? null);
        $add('font-size', $typography['fontSize'] ?? null);
        $add('font-weight', $typography['fontWeight'] ?? null);
        $add('line-height', $typography['lineHeight'] ?? null);
        $add('letter-spacing', $typography['letterSpacing'] ?? null);

        $color = is_array($style['color'] ?? null) ? $style['color'] : [];
        $add('color', $color['text'] ?? null);

        $background = is_array($style['background'] ?? null) ? $style['background'] : [];
        $add('background-color', $background['color'] ?? null);

        $gradient = self::safeValue($background['gradient'] ?? null, 300);
        if ($gradient !== '' && preg_match('/^(linear|radial|conic)-gradient\(/i', $gradient) === 1) {
            $out[] = 'background-image:'.$gradient;
        }

        $image = BlockData::mediaUrl($background['image'] ?? null);
        if ($image !== null) {
            $out[] = 'background-image:url("'.$image.'")';
            $out[] = 'background-size:cover';
            $out[] = 'background-position:center';
        }

        $border = is_array($style['border'] ?? null) ? $style['border'] : [];
        $add('border-width', $border['width'] ?? null);
        $borderStyle = self::safeValue($border['style'] ?? null);
        if (in_array($borderStyle, ['solid', 'dashed', 'dotted', 'double', 'none'], true)) {
            $out[] = 'border-style:'.$borderStyle;
        }
        $add('border-color', $border['color'] ?? null);
        $add('border-radius', $border['radius'] ?? null);
        $add('box-shadow', $border['shadow'] ?? null);

        return $out;
    }

    public static function safeValue(mixed $value, int $max = 200): string
    {
        if (! is_string($value) && ! is_numeric($value)) {
            return '';
        }

        $value = trim((string) $value);
        $value = str_replace(["\r", "\n", "\0"], ' ', $value);
        $value = preg_replace('/[;{}<>]/', '', $value) ?? '';
        $value = preg_replace('/\/\*.*?\*\//', '', $value) ?? '';

        return trim(mb_substr($value, 0, $max));
    }

    public static function safeColor(mixed $value, string $fallback = ''): string
    {
        $value = self::safeValue($value, 100);

        if ($value === '' || preg_match('/^[#A-Za-z0-9(),.%\s-]+$/', $value) !== 1) {
            return $fallback;
        }

        return $value;
    }
}
