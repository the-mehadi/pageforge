<?php

namespace Pageforge\PageBuilder;

use Closure;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Facades\Gate;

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
}
