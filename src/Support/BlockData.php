<?php

namespace Pageforge\PageBuilder\Support;

class BlockData
{
    public static function alignClass(?string $alignment): string
    {
        $alignment = in_array($alignment, ['left', 'center', 'right'], true) ? $alignment : 'left';

        return 'pb-align-'.$alignment;
    }

    public static function safeLink(?string $value): string
    {
        $link = trim((string) $value);

        if ($link === '' || str_starts_with($link, '/') || str_starts_with($link, '#')) {
            return $link !== '' ? $link : '#';
        }

        return preg_match('/^(https?:|mailto:|tel:)/i', $link) === 1 ? $link : '#';
    }

    public static function hasLink(?string $value): bool
    {
        $link = trim((string) $value);

        return $link !== '' && self::safeLink($link) !== '#';
    }

    public static function mediaUrl(?string $value): ?string
    {
        $url = trim((string) $value);

        if ($url === '') {
            return null;
        }

        if (str_starts_with($url, '/')) {
            return $url;
        }

        return preg_match('/^https?:\/\//i', $url) === 1 ? $url : null;
    }

    public static function embedVideoUrl(?string $value): ?string
    {
        $raw = trim((string) $value);

        if ($raw === '') {
            return null;
        }

        $parts = parse_url($raw);

        if (! is_array($parts) || empty($parts['host'])) {
            return null;
        }

        $scheme = strtolower($parts['scheme'] ?? '');

        if (! in_array($scheme, ['http', 'https'], true)) {
            return null;
        }

        $host = strtolower(preg_replace('/^(www\.|m\.)/', '', $parts['host']));
        $path = $parts['path'] ?? '';
        $idPattern = '/^[A-Za-z0-9_-]{6,}$/';

        if ($host === 'youtu.be') {
            $id = trim(explode('/', trim($path, '/'))[0] ?? '');

            return preg_match($idPattern, $id) === 1 ? 'https://www.youtube.com/embed/'.$id : null;
        }

        if ($host === 'youtube.com' || $host === 'youtube-nocookie.com') {
            if ($path === '/watch') {
                parse_str($parts['query'] ?? '', $query);
                $id = (string) ($query['v'] ?? '');

                return preg_match($idPattern, $id) === 1 ? 'https://www.youtube.com/embed/'.$id : null;
            }

            if (preg_match('#^/(?:embed|shorts)/([A-Za-z0-9_-]{6,})#', $path, $matches) === 1) {
                return 'https://www.youtube.com/embed/'.$matches[1];
            }

            return null;
        }

        if ($host === 'vimeo.com') {
            $id = trim(explode('/', trim($path, '/'))[0] ?? '');

            return preg_match('/^\d+$/', $id) === 1 ? 'https://player.vimeo.com/video/'.$id : null;
        }

        if ($host === 'player.vimeo.com') {
            if (preg_match('#^/video/(\d+)#', $path, $matches) === 1) {
                return 'https://player.vimeo.com/video/'.$matches[1];
            }
        }

        return null;
    }

    public static function headingTag(?string $tag): string
    {
        return in_array($tag, ['h1', 'h2', 'h3', 'h4', 'h5', 'h6'], true) ? $tag : 'h2';
    }

    public static function videoRatio(?string $ratio): string
    {
        return in_array($ratio, ['16:9', '4:3', '1:1'], true) ? $ratio : '16:9';
    }

    public static function isLazy(?string $lazy): bool
    {
        return $lazy !== 'no';
    }

    public static function buttonVariant(?string $variant): string
    {
        return in_array($variant, ['solid', 'outline'], true) ? $variant : 'solid';
    }

    public static function buttonSize(?string $size): string
    {
        return in_array($size, ['small', 'medium', 'large'], true) ? $size : 'medium';
    }

    public static function containerDirection(?string $direction): string
    {
        return $direction === 'row' ? 'row' : 'column';
    }

    public static function containerJustify(?string $justify): string
    {
        return [
            'start' => 'flex-start',
            'center' => 'center',
            'end' => 'flex-end',
            'flex-end' => 'flex-end',
            'space-between' => 'space-between',
        ][$justify] ?? 'flex-start';
    }

    public static function containerAlign(?string $align): string
    {
        return [
            'stretch' => 'stretch',
            'start' => 'flex-start',
            'center' => 'center',
            'end' => 'flex-end',
            'flex-end' => 'flex-end',
        ][$align] ?? 'stretch';
    }

    public static function clampNumber(mixed $value, float $min, float $max, float $default): float
    {
        if (! is_numeric($value)) {
            return $default;
        }

        return min(max((float) $value, $min), $max);
    }

    public static function galleryColumns(mixed $columns): int
    {
        $columns = (int) $columns;

        return in_array($columns, [2, 3, 4], true) ? $columns : 3;
    }

    public static function galleryItems(mixed $items): array
    {
        if (! is_array($items)) {
            return [];
        }

        $result = [];

        foreach ($items as $item) {
            if (! is_array($item)) {
                continue;
            }

            $src = self::mediaUrl($item['src'] ?? null);

            if ($src === null) {
                continue;
            }

            $result[] = [
                'src' => $src,
                'alt' => mb_substr(trim((string) ($item['alt'] ?? '')), 0, 255),
            ];
        }

        return $result;
    }

    public static function sliderItems(mixed $items): array
    {
        if (! is_array($items)) {
            return [];
        }

        $result = [];

        foreach ($items as $item) {
            if (! is_array($item)) {
                continue;
            }

            $src = self::mediaUrl($item['image'] ?? null);

            if ($src === null) {
                continue;
            }

            $result[] = [
                'image' => $src,
                'caption' => mb_substr(trim((string) ($item['caption'] ?? '')), 0, 255),
            ];
        }

        return $result;
    }

    public static function icons(): array
    {
        return [
            'star' => '<path d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2z"/>',
            'check' => '<path d="M20 6L9 17l-5-5"/>',
            'arrow-right' => '<path d="M5 12h14"/><path d="M13 6l6 6-6 6"/>',
            'heart' => '<path d="M20.8 4.6a5.5 5.5 0 0 0-7.8 0L12 5.6l-1-1a5.5 5.5 0 0 0-7.8 7.8l1 1L12 21l7.8-7.6 1-1a5.5 5.5 0 0 0 0-7.8z"/>',
            'mail' => '<rect x="2" y="4" width="20" height="16" rx="2"/><path d="M22 6l-10 7L2 6"/>',
            'phone' => '<path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72c.13.96.36 1.9.7 2.81a2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45c.89.34 1.83.57 2.81.7A2 2 0 0 1 22 16.92z"/>',
        ];
    }

    public static function iconName(?string $name): string
    {
        $name = (string) $name;

        return array_key_exists($name, self::icons()) ? $name : 'star';
    }

    public static function iconSvg(?string $name): string
    {
        $key = self::iconName($name);

        return '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'.self::icons()[$key].'</svg>';
    }

    public static function safeColor(?string $color, string $fallback = ''): string
    {
        $color = trim((string) $color);

        if ($color === '' || preg_match('/^[#A-Za-z0-9(),.%\s-]+$/', $color) !== 1) {
            return $fallback;
        }

        return $color;
    }
}
