@php($tag = \Pageforge\PageBuilder\Support\BlockData::headingTag($props['tag'] ?? null))
<{{ $tag }} class="pb-heading {{ \Pageforge\PageBuilder\Support\BlockData::alignClass($props['alignment'] ?? null) }}">{{ $props['text'] ?? 'Your heading' }}</{{ $tag }}>
