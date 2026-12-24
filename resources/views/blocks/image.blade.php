@php
    $src = \Pageforge\PageBuilder\Support\BlockData::mediaUrl($props['src'] ?? null);
    $width = \Pageforge\PageBuilder\Support\BlockData::clampNumber($props['width'] ?? 100, 1, 100, 100);
    $alignment = \Pageforge\PageBuilder\Support\BlockData::alignClass($props['alignment'] ?? null);
    $hasLink = \Pageforge\PageBuilder\Support\BlockData::hasLink($props['link'] ?? null);
    $href = \Pageforge\PageBuilder\Support\BlockData::safeLink($props['link'] ?? '');
@endphp
<div class="pb-image {{ $alignment }}">
    @if ($hasLink)<a href="{{ $href }}">@endif
    @if ($src)
        <img src="{{ $src }}" alt="{{ $props['alt'] ?? '' }}" style="width: {{ $width }}%;" loading="lazy">
    @else
        <div class="pb-image__placeholder" aria-hidden="true">No image</div>
    @endif
    @if ($hasLink)</a>@endif
</div>
