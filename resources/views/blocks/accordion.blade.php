@php
    $items = is_array($props['items'] ?? null) ? $props['items'] : [];
    $openFirst = ($props['openFirst'] ?? 'yes') === 'yes';
@endphp
@if (count($items) > 0)
    <div class="pb-accordion">
        @foreach ($items as $index => $item)
            @php
                $item = is_array($item) ? $item : [];
                $title = trim((string) ($item['title'] ?? '')) ?: 'Item '.($index + 1);
                $content = (string) ($item['content'] ?? '');
            @endphp
            <details class="pb-accordion__item"@if ($openFirst && $index === 0) open @endif>
                <summary class="pb-accordion__summary">{{ $title }}</summary>
                <div class="pb-accordion__content">{{ $content }}</div>
            </details>
        @endforeach
    </div>
@else
    <div class="pb-accordion__placeholder">Accordion</div>
@endif
