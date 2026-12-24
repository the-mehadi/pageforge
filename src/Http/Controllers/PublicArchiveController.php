<?php

namespace Pageforge\PageBuilder\Http\Controllers;

use Illuminate\Routing\Controller;
use Pageforge\PageBuilder\Support\DynamicDataRegistry;
use Pageforge\PageBuilder\Support\PageRenderer;
use Pageforge\PageBuilder\Support\ThemeResolver;

class PublicArchiveController extends Controller
{
    public function __construct(
        private readonly PageRenderer $renderer,
        private readonly ThemeResolver $themes,
        private readonly DynamicDataRegistry $dynamic,
    ) {}

    public function show()
    {
        $items = $this->dynamic->resolve('pages', ['slug' => '']);
        $context = ['slug' => '', 'loop_items' => $items];
        $template = $this->themes->find('archive', null, $context);

        $data = $template && is_array($template->data)
            ? $template->data
            : ['content' => [[
                'type' => 'Loop',
                'props' => [
                    'id' => 'archive-loop',
                    'source' => 'pages',
                    'columns' => '3',
                    'showImage' => 'yes',
                    'showExcerpt' => 'yes',
                ],
            ]]];

        $content = $this->renderer->renderTemplate($data, $context);
        $css = $content['css'];

        $headerHtml = '';
        $header = $this->themes->find('header', null, $context);

        if ($header) {
            $payload = $this->renderer->renderTemplate(is_array($header->data) ? $header->data : [], $context);
            $headerHtml = $payload['html'];
            $css .= $payload['css'];
        }

        $footerHtml = '';
        $footer = $this->themes->find('footer', null, $context);

        if ($footer) {
            $payload = $this->renderer->renderTemplate(is_array($footer->data) ? $footer->data : [], $context);
            $footerHtml = $payload['html'];
            $css .= $payload['css'];
        }

        return view(config('pagebuilder.public.layout', 'pagebuilder::layout'), [
            'page' => null,
            'title' => 'Pages',
            'description' => '',
            'ogImage' => null,
            'header' => $headerHtml,
            'footer' => $footerHtml,
            'popups' => '',
            'content' => $content['html'],
            'styles' => $css,
        ]);
    }
}
