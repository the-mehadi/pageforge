<?php

namespace Pageforge\PageBuilder\Http\Controllers;

use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Cache;
use Pageforge\PageBuilder\Models\Page;
use Pageforge\PageBuilder\Support\BlockData;
use Pageforge\PageBuilder\Support\PageRenderer;
use Pageforge\PageBuilder\Support\PopupResolver;
use Pageforge\PageBuilder\Support\ThemeResolver;

class PublicPageController extends Controller
{
    public function __construct(
        private readonly PageRenderer $renderer,
        private readonly ThemeResolver $themes,
        private readonly PopupResolver $popups,
    ) {}

    public function show(string $slug)
    {
        $page = Page::query()->where('slug', $slug)->published()->first();

        if (! $page) {
            return $this->notFound($slug);
        }

        $hasForm = $this->renderer->containsType($page->publishedData(), 'Form');

        if ($hasForm) {
            $payload = $this->compose($page);
        } else {
            $store = Cache::store(config('pagebuilder.cache.store'));
            $payload = $store->remember(
                $page->cacheKey(),
                config('pagebuilder.cache.ttl', 3600),
                fn () => $this->compose($page),
            );
        }

        $meta = $page->publishedMeta();

        return view(config('pagebuilder.public.layout', 'pagebuilder::layout'), [
            'page' => $page,
            'title' => (string) ($meta['seo_title'] ?? $page->title),
            'description' => (string) ($meta['description'] ?? ''),
            'ogImage' => BlockData::mediaUrl($meta['og_image'] ?? null),
            'header' => $payload['header'],
            'footer' => $payload['footer'],
            'popups' => $payload['popups'],
            'content' => $payload['html'],
            'styles' => $payload['css'],
        ]);
    }

    private function compose(Page $page): array
    {
        $pagePayload = $this->renderer->render($page);
        $context = ['page' => $page, 'slug' => $page->slug];
        $single = $this->themes->find('single', $page);

        if ($single) {
            $singlePayload = $this->renderer->renderTemplate(
                is_array($single->data) ? $single->data : [],
                array_merge($context, ['page_content' => $pagePayload['html']]),
            );
            $html = $singlePayload['html'];
            $css = $pagePayload['css'].$singlePayload['css'];
        } else {
            $html = $pagePayload['html'];
            $css = $pagePayload['css'];
        }

        $headerHtml = '';
        $header = $this->themes->find('header', $page);

        if ($header) {
            $payload = $this->renderer->renderTemplate(is_array($header->data) ? $header->data : [], $context);
            $headerHtml = $payload['html'];
            $css .= $payload['css'];
        }

        $footerHtml = '';
        $footer = $this->themes->find('footer', $page);

        if ($footer) {
            $payload = $this->renderer->renderTemplate(is_array($footer->data) ? $footer->data : [], $context);
            $footerHtml = $payload['html'];
            $css .= $payload['css'];
        }

        $popupHtml = '';

        foreach ($this->popups->forPage($page) as $popup) {
            $payload = $this->renderer->renderPopup($popup, $context);
            $popupHtml .= $payload['html'];
            $css .= $payload['css'];
        }

        return [
            'html' => $html,
            'header' => $headerHtml,
            'footer' => $footerHtml,
            'popups' => $popupHtml,
            'css' => $css,
        ];
    }

    private function notFound(string $slug)
    {
        $context = ['slug' => $slug];
        $template = $this->themes->find('not_found', null, $context);

        if (! $template) {
            abort(404);
        }

        $payload = $this->renderer->renderTemplate(is_array($template->data) ? $template->data : [], $context);
        $css = $payload['css'];

        $headerHtml = '';
        $header = $this->themes->find('header', null, $context);

        if ($header) {
            $headerPayload = $this->renderer->renderTemplate(is_array($header->data) ? $header->data : [], $context);
            $headerHtml = $headerPayload['html'];
            $css .= $headerPayload['css'];
        }

        $footerHtml = '';
        $footer = $this->themes->find('footer', null, $context);

        if ($footer) {
            $footerPayload = $this->renderer->renderTemplate(is_array($footer->data) ? $footer->data : [], $context);
            $footerHtml = $footerPayload['html'];
            $css .= $footerPayload['css'];
        }

        return response()->view(config('pagebuilder.public.layout', 'pagebuilder::layout'), [
            'page' => null,
            'title' => $template->name,
            'description' => '',
            'ogImage' => null,
            'header' => $headerHtml,
            'footer' => $footerHtml,
            'popups' => '',
            'content' => $payload['html'],
            'styles' => $css,
        ], 404);
    }
}
