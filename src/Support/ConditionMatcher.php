<?php

namespace Pageforge\PageBuilder\Support;

class ConditionMatcher
{
    public static function matches(?array $conditions, array $context = []): bool
    {
        $conditions = is_array($conditions) ? $conditions : [];
        $rules = is_array($conditions['rules'] ?? null) ? $conditions['rules'] : [];

        if ($rules === []) {
            return true;
        }

        $match = ($conditions['match'] ?? 'all') === 'any' ? 'any' : 'all';
        $slug = (string) ($context['slug'] ?? '');
        $results = [];

        foreach ($rules as $rule) {
            if (! is_array($rule)) {
                continue;
            }

            $type = (string) ($rule['type'] ?? 'all');
            $value = trim((string) ($rule['value'] ?? ''));

            $results[] = match ($type) {
                'page' => $slug !== '' && $slug === $value,
                'prefix' => $value !== '' && str_starts_with($slug, $value),
                default => true,
            };
        }

        if ($results === []) {
            return true;
        }

        return $match === 'any' ? in_array(true, $results, true) : ! in_array(false, $results, true);
    }
}
