@php
    $size = \Pageforge\PageBuilder\Support\BlockData::clampNumber($props['size'] ?? 40, 12, 96, 40);
    $alignment = \Pageforge\PageBuilder\Support\BlockData::alignClass($props['alignment'] ?? null);
@endphp
<div class="pb-icon-box {{ $alignment }}">
    <span class="pb-icon" style="width: {{ $size }}px; height: {{ $size }}px; color: var(--pb-color-primary, #1f5fd1);">{!! \Pageforge\PageBuilder\Support\BlockData::iconSvg($props['icon'] ?? null) !!}</span>
    <h3 class="pb-icon-box__title">{{ $props['title'] ?? '' }}</h3>
    <p class="pb-icon-box__text">{{ $props['text'] ?? '' }}</p>
</div>
