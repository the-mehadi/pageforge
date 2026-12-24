@php
    $items = is_array($props['items'] ?? null) ? $props['items'] : [];
    $uid = \Pageforge\PageBuilder\Support\BlockStyle::elementId($props, 'Tabs');
@endphp
@if (count($items) > 0)
    <div class="pb-tabs">
        @foreach ($items as $index => $item)
            @php
                $item = is_array($item) ? $item : [];
                $label = trim((string) ($item['label'] ?? '')) ?: 'Tab '.($index + 1);
                $content = (string) ($item['content'] ?? '');
            @endphp
            <div class="pb-tab">
                <input class="pb-sr-only pb-tabs__input" type="radio" name="{{ $uid }}-tabs" id="{{ $uid }}-tab-{{ $index }}"@if ($index === 0) checked @endif>
                <label class="pb-tabs__label" for="{{ $uid }}-tab-{{ $index }}">{{ $label }}</label>
                <div class="pb-tabs__panel" role="tabpanel">{{ $content }}</div>
            </div>
        @endforeach
    </div>
@else
    <div class="pb-tabs__placeholder">Tabs</div>
@endif
