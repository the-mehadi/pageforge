<?php

namespace Pageforge\PageBuilder\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Pageforge\PageBuilder\PageBuilder;
use Symfony\Component\HttpFoundation\Response;

class AuthorizePageBuilder
{
    public function __construct(
        private readonly PageBuilder $pageBuilder,
    ) {}

    public function handle(Request $request, Closure $next, string $ability = 'edit'): Response
    {
        if (! $this->pageBuilder->allows($ability, $request->user())) {
            abort(403);
        }

        return $next($request);
    }
}
