@php
    $count = in_array((int) ($props['count'] ?? 3), [2, 3, 4], true) ? (int) ($props['count'] ?? 3) : 3;
    $gap = \Pageforge\PageBuilder\Support\BlockData::clampNumber($props['gap'] ?? 16, 0, 96, 16);
    $keys = ['col1', 'col2', 'col3', 'col4'];
@endphp
<div class="pb-columns pb-columns--{{ $count }}" style="gap: {{ $gap }}px;">
    @for ($i = 0; $i < $count; $i++)
        <div class="pb-columns__col">{!! $slots[$keys[$i]] ?? '' !!}</div>
    @endfor
</div>
