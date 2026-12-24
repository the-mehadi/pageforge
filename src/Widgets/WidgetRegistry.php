<?php

namespace Pageforge\PageBuilder\Widgets;

use InvalidArgumentException;

class WidgetRegistry
{
    /** @var array<string, Widget> */
    private array $widgets = [];

    public function register(Widget|string $widget): void
    {
        if (is_string($widget)) {
            $widget = app($widget);
        }

        if (! $widget instanceof Widget) {
            throw new InvalidArgumentException('Registered widget must extend '.Widget::class);
        }

        $this->widgets[$widget->type()] = $widget;
    }

    public function has(string $type): bool
    {
        return array_key_exists($type, $this->widgets);
    }

    public function get(string $type): ?Widget
    {
        return $this->widgets[$type] ?? null;
    }

    /** @return array<string, Widget> */
    public function all(): array
    {
        return $this->widgets;
    }

    public function definitions(): array
    {
        $definitions = [];

        foreach ($this->widgets as $type => $widget) {
            $definitions[] = [
                'type' => $type,
                'label' => $widget->label(),
                'category' => $widget->category(),
                'fields' => $widget->fields(),
                'defaultProps' => $widget->defaultProps(),
            ];
        }

        return $definitions;
    }
}
