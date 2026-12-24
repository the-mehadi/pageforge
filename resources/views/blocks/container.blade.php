@php
    $layout = ($props['width'] ?? 'boxed') === 'full' ? 'full' : 'boxed';
    $direction = \Pageforge\PageBuilder\Support\BlockData::containerDirection($props['direction'] ?? null);
    $justify = \Pageforge\PageBuilder\Support\BlockData::containerJustify($props['justify'] ?? null);
    $align = \Pageforge\PageBuilder\Support\BlockData::containerAlign($props['align'] ?? null);
    $gap = \Pageforge\PageBuilder\Support\BlockData::clampNumber($props['gap'] ?? 16, 0, 120, 16);
@endphp
<div class="pb-container pb-container--{{ $layout }}">
    <div class="pb-container__items" style="display: flex;flex-direction: {{ $direction }};justify-content: {{ $justify }};align-items: {{ $align }};gap: {{ $gap }}px;">
        {!! $children !!}
    </div>
</div>
