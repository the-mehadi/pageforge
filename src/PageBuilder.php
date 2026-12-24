<?php

namespace Pageforge\PageBuilder;

use Closure;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Facades\Gate;
use Pageforge\PageBuilder\Support\DynamicDataRegistry;
use Pageforge\PageBuilder\Widgets\Widget;
use Pageforge\PageBuilder\Widgets\WidgetRegistry;

class PageBuilder
{
    public function allows(string $ability, ?Authenticatable $user = null): bool
    {
        $permission = config("pagebuilder.permissions.{$ability}");

        if ($permission === null) {
            return false;
        }

        if ($permission instanceof Closure) {
            return (bool) $permission($user);
        }

        return $user !== null && Gate::forUser($user)->allows($permission);
    }

    public function widget(Widget|string $widget): static
    {
        app(WidgetRegistry::class)->register($widget);

        return $this;
    }

    public function dynamicData(string $key, string $label, callable $resolver): static
    {
        app(DynamicDataRegistry::class)->register($key, $label, $resolver);

        return $this;
    }
}
