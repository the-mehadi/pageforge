@php
    $color = \Pageforge\PageBuilder\Support\BlockData::safeColor($props['color'] ?? null, '#cccccc');
    $thickness = \Pageforge\PageBuilder\Support\BlockData::clampNumber($props['thickness'] ?? 2, 1, 20, 2);
    $width = \Pageforge\PageBuilder\Support\BlockData::clampNumber($props['width'] ?? 100, 1, 100, 100);
    $lineStyle = in_array($props['lineStyle'] ?? 'solid', ['solid', 'dashed', 'dotted'], true) ? $props['lineStyle'] : 'solid';
@endphp
<div class="pb-divider" style="border-top: {{ $thickness }}px {{ $lineStyle }} {{ $color }}; width: {{ $width }}%;"></div>
