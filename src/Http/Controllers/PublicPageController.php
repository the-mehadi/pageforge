<?php

namespace Pageforge\PageBuilder\Http\Controllers;

use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Cache;
use Pageforge\PageBuilder\Models\Page;
use Pageforge\PageBuilder\Support\BlockData;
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

        $hasForm = $this->renderer->containsType($page->publishedData(), 'Form');

        if ($hasForm) {
            $payload = $this->renderer->render($page);
        } else {
            $store = Cache::store(config('pagebuilder.cache.store'));
            $payload = $store->remember(
                $page->cacheKey(),
                config('pagebuilder.cache.ttl', 3600),
                fn () => $this->renderer->render($page),
            );
        }

        $meta = $page->publishedMeta();

        return view(config('pagebuilder.public.layout', 'pagebuilder::layout'), [
            'page' => $page,
            'title' => (string) ($meta['seo_title'] ?? $page->title),
            'description' => (string) ($meta['description'] ?? ''),
            'ogImage' => BlockData::mediaUrl($meta['og_image'] ?? null),
            'content' => $payload['html'],
            'styles' => $payload['css'],
        ]);
    }
}
