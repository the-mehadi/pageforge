<?php

namespace Pageforge\PageBuilder\Support;

use Pageforge\PageBuilder\Models\Page;
use Pageforge\PageBuilder\Models\ThemeTemplate;

class ThemeResolver
{
    public function find(string $type, ?Page $page = null, array $context = []): ?ThemeTemplate
    {
        $context = array_merge(
            $page !== null ? ['page' => $page, 'slug' => $page->slug] : [],
            $context,
        );

        $templates = ThemeTemplate::query()
            ->where('type', $type)
            ->where('is_active', true)
            ->orderByDesc('priority')
            ->orderByDesc('id')
            ->get();

        foreach ($templates as $template) {
            if (ConditionMatcher::matches($template->conditions, $context)) {
                return $template;
            }
        }

        return null;
    }
}
