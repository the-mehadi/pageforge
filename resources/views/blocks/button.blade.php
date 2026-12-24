@php
    $href = \Pageforge\PageBuilder\Support\BlockData::safeLink($props['link'] ?? '');
    $newTab = ($props['newTab'] ?? 'no') === 'yes';
    $variant = \Pageforge\PageBuilder\Support\BlockData::buttonVariant($props['variant'] ?? null);
    $size = \Pageforge\PageBuilder\Support\BlockData::buttonSize($props['size'] ?? null);
@endphp
<a class="pb-button pb-button--{{ $variant }} pb-button--{{ $size }}" href="{{ $href }}"@if ($newTab) target="_blank" rel="noopener noreferrer"@endif>{{ $props['text'] ?? 'Click here' }}</a>
