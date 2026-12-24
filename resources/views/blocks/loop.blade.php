@php
    $items = is_array($items ?? null) ? $items : [];
    $columns = in_array((int) ($props['columns'] ?? 3), [1, 2, 3], true) ? (int) ($props['columns'] ?? 3) : 3;
    $showImage = ($props['showImage'] ?? 'yes') === 'yes';
    $showExcerpt = ($props['showExcerpt'] ?? 'yes') === 'yes';
@endphp
@if (count($items) > 0)
    <div class="pb-loop pb-loop--cols-{{ $columns }}">
        @foreach ($items as $item)
            @php
                $item = is_array($item) ? $item : [];
                $title = trim((string) ($item['title'] ?? ''));
                $url = \Pageforge\PageBuilder\Support\BlockData::safeLink($item['url'] ?? '');
                $excerpt = trim((string) ($item['excerpt'] ?? ''));
                $image = \Pageforge\PageBuilder\Support\BlockData::mediaUrl($item['image'] ?? null);
            @endphp
            <article class="pb-loop__item">
                @if ($showImage && $image)
                    <a class="pb-loop__image-link" href="{{ $url }}"><img src="{{ $image }}" alt="{{ $title }}" loading="lazy"></a>
                @endif
                <h3 class="pb-loop__title"><a href="{{ $url }}">{{ $title }}</a></h3>
                @if ($showExcerpt && $excerpt !== '')
                    <p class="pb-loop__excerpt">{{ $excerpt }}</p>
                @endif
            </article>
        @endforeach
    </div>
@else
    <div class="pb-loop__placeholder">Loop</div>
@endif
