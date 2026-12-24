@php
    $items = \Pageforge\PageBuilder\Support\BlockData::sliderItems($props['items'] ?? []);
    $height = \Pageforge\PageBuilder\Support\BlockData::clampNumber($props['height'] ?? 360, 120, 800, 360);
@endphp
@if (count($items) > 0)
    <div class="pb-slider" role="region" aria-label="Slider" style="--pb-slider-height: {{ $height }}px;">
        <div class="pb-slider__track">
            @foreach ($items as $item)
                <figure class="pb-slider__slide">
                    <img src="{{ $item['image'] }}" alt="{{ $item['caption'] }}" loading="lazy">
                    @if ($item['caption'] !== '')
                        <figcaption class="pb-slider__caption">{{ $item['caption'] }}</figcaption>
                    @endif
                </figure>
            @endforeach
        </div>
    </div>
@else
    <div class="pb-slider__placeholder">Slider</div>
@endif
