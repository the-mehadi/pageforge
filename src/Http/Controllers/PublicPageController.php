<?php

namespace Pageforge\PageBuilder\Http\Controllers;

use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Cache;
use Pageforge\PageBuilder\Models\Page;
use Pageforge\PageBuilder\Support\PageRenderer;

class PublicPageController extends Controller
{
    public function __construct(
        private readonly PageRenderer $renderer,
    ) {}

    public function show(string $slug)
    {
        $page = Page::query()->where('slug', $slug)->published()->first();

        if (! $page) {
            abort(404);
        }

        $store = Cache::store(config('pagebuilder.cache.store'));
        $payload = $store->remember(
            $page->cacheKey(),
            config('pagebuilder.cache.ttl', 3600),
            fn () => $this->renderer->render($page),
        );

        return view(config('pagebuilder.public.layout', 'pagebuilder::layout'), [
            'page' => $page,
            'title' => $page->title,
            'description' => is_array($page->meta) ? (string) ($page->meta['description'] ?? '') : '',
            'content' => $payload['html'],
            'styles' => $payload['css'],
        ]);
    }
}
