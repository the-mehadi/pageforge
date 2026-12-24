<?php

namespace Pageforge\PageBuilder\Widgets;

use Illuminate\Contracts\View\View;

abstract class Widget
{
    abstract public function type(): string;

    abstract public function label(): string;

    public function category(): string
    {
        return 'Custom';
    }

    public function fields(): array
    {
        return [];
    }

    public function defaultProps(): array
    {
        return [];
    }

    abstract public function render(array $props): string|View;

    public function preview(array $props): string|View
    {
        return $this->render($props);
    }
}
