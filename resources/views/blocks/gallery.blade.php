@php
    $items = \Pageforge\PageBuilder\Support\BlockData::galleryItems($props['images'] ?? []);
    $columns = \Pageforge\PageBuilder\Support\BlockData::galleryColumns($props['columns'] ?? null);
    $gap = \Pageforge\PageBuilder\Support\BlockData::clampNumber($props['gap'] ?? 12, 0, 64, 12);
@endphp
@if (count($items) > 0)
    <div class="pb-gallery pb-gallery--cols-{{ $columns }}" style="gap: {{ $gap }}px;">
        @foreach ($items as $item)
            <figure class="pb-gallery__item">
                <img src="{{ $item['src'] }}" alt="{{ $item['alt'] }}" loading="lazy">
            </figure>
        @endforeach
    </div>
@else
    <div class="pb-gallery__placeholder">Gallery</div>
@endif
