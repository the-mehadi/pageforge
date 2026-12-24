@php
    $embed = \Pageforge\PageBuilder\Support\BlockData::embedVideoUrl($props['url'] ?? null);
    $ratio = \Pageforge\PageBuilder\Support\BlockData::videoRatio($props['ratio'] ?? null);
    $lazy = \Pageforge\PageBuilder\Support\BlockData::isLazy($props['lazy'] ?? null);
@endphp
<div class="pb-video" style="aspect-ratio: {{ str_replace(':', ' / ', $ratio) }};">
    @if ($embed)
        <iframe src="{{ $embed }}" title="Embedded video" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share" allowfullscreen loading="{{ $lazy ? 'lazy' : 'eager' }}"></iframe>
    @else
        <div class="pb-video__placeholder">Video</div>
    @endif
</div>
