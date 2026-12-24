@php
    $avatar = \Pageforge\PageBuilder\Support\BlockData::mediaUrl($props['avatar'] ?? null);
    $quote = (string) ($props['quote'] ?? '');
    $author = (string) ($props['author'] ?? '');
    $role = (string) ($props['role'] ?? '');
@endphp
<figure class="pb-testimonial">
    @if ($avatar)
        <img class="pb-testimonial__avatar" src="{{ $avatar }}" alt="{{ $author }}" loading="lazy">
    @endif
    <blockquote class="pb-testimonial__quote">{{ $quote }}</blockquote>
    @if ($author !== '' || $role !== '')
        <figcaption class="pb-testimonial__meta">
            @if ($author !== '')<strong class="pb-testimonial__author">{{ $author }}</strong>@endif
            @if ($role !== '')<span class="pb-testimonial__role">{{ $role }}</span>@endif
        </figcaption>
    @endif
</figure>
