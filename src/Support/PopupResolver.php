<?php

namespace Pageforge\PageBuilder\Support;

use Illuminate\Support\Collection;
use Pageforge\PageBuilder\Models\Page;
use Pageforge\PageBuilder\Models\Popup;

class PopupResolver
{
    public function forPage(Page $page): Collection
    {
        return Popup::query()
            ->where('is_active', true)
            ->orderByDesc('priority')
            ->orderByDesc('id')
            ->get()
            ->filter(fn (Popup $popup) => ConditionMatcher::matches($popup->conditions, ['page' => $page, 'slug' => $page->slug]))
            ->values();
    }
}
