@php
    $size = \Pageforge\PageBuilder\Support\BlockData::clampNumber($props['size'] ?? 32, 12, 96, 32);
    $color = \Pageforge\PageBuilder\Support\BlockData::safeColor($props['color'] ?? null, 'currentColor');
@endphp
<span class="pb-icon" style="width: {{ $size }}px; height: {{ $size }}px; color: {{ $color }};">{!! \Pageforge\PageBuilder\Support\BlockData::iconSvg($props['icon'] ?? null) !!}</span>
