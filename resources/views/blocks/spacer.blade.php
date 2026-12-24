@php($height = \Pageforge\PageBuilder\Support\BlockData::clampNumber($props['height'] ?? 40, 0, 400, 40))
<div class="pb-spacer" style="height: {{ $height }}px;" aria-hidden="true"></div>
