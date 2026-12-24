@php
    $title = (string) ($props['title'] ?? '');
    $price = (string) ($props['price'] ?? '');
    $period = (string) ($props['period'] ?? '');
    $features = is_array($props['features'] ?? null) ? $props['features'] : [];
    $buttonText = trim((string) ($props['buttonText'] ?? '')) ?: 'Choose plan';
    $href = \Pageforge\PageBuilder\Support\BlockData::safeLink($props['buttonLink'] ?? '');
    $featured = ($props['featured'] ?? 'no') === 'yes';
@endphp
<div class="pb-pricing{{ $featured ? ' pb-pricing--featured' : '' }}">
    @if ($title !== '')<h3 class="pb-pricing__title">{{ $title }}</h3>@endif
    <div class="pb-pricing__price">
        <span class="pb-pricing__amount">{{ $price }}</span>
        @if ($period !== '')<span class="pb-pricing__period">/ {{ $period }}</span>@endif
    </div>
    @if (count($features) > 0)
        <ul class="pb-pricing__features">
            @foreach ($features as $feature)
                @php($text = is_array($feature) ? trim((string) ($feature['text'] ?? '')) : trim((string) $feature))
                @if ($text !== '')<li>{{ $text }}</li>@endif
            @endforeach
        </ul>
    @endif
    <a class="pb-button pb-button--medium {{ $featured ? 'pb-button--solid' : 'pb-button--outline' }}" href="{{ $href }}">{{ $buttonText }}</a>
</div>
