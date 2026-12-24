<?php

namespace Pageforge\PageBuilder\Support;

use Pageforge\PageBuilder\Models\Page;
use Pageforge\PageBuilder\Models\Popup;
use Pageforge\PageBuilder\Models\Setting;
use Pageforge\PageBuilder\Widgets\WidgetRegistry;

class PageRenderer
{
    private ?string $pageSlug = null;

    private array $context = [];

    public function __construct(
        private readonly WidgetRegistry $widgets,
        private readonly DynamicDataRegistry $dynamic,
    ) {}

    public function render(Page $page): array
    {
        $previous = $this->context;
        $this->pageSlug = $page->slug;
        $this->context = array_merge($previous, ['page' => $page, 'slug' => $page->slug]);

        $data = $page->publishedData();
        $css = BlockStyle::designCss(Setting::getValue('design', []));
        $html = $this->renderBlocks(is_array($data['content'] ?? null) ? $data['content'] : [], $css);

        $this->pageSlug = null;
        $this->context = $previous;

        return ['html' => $html, 'css' => $css];
    }

    public function renderTemplate(array $data, array $context = []): array
    {
        $previous = $this->context;
        $this->context = $context;
        $this->pageSlug = isset($context['slug']) ? (string) $context['slug'] : null;

        $css = BlockStyle::designCss(Setting::getValue('design', []));
        $html = $this->renderBlocks(is_array($data['content'] ?? null) ? $data['content'] : [], $css);

        $this->pageSlug = null;
        $this->context = $previous;

        return ['html' => $html, 'css' => $css];
    }

    public function renderPopup(Popup $popup, array $context = []): array
    {
        $payload = $this->renderTemplate(
            is_array($popup->data) ? $popup->data : [],
            array_merge($context, ['popup' => $popup]),
        );

        $html = '<div class="pb-popup" data-pb-popup="'.e((string) $popup->id).'" data-trigger="'.e($popup->trigger_type).'" data-trigger-value="'.e((string) ($popup->trigger_value ?? '')).'" hidden role="dialog" aria-modal="true" aria-label="'.e($popup->name).'">'
            .'<div class="pb-popup__overlay" data-pb-popup-close></div>'
            .'<div class="pb-popup__dialog">'
            .'<button type="button" class="pb-popup__close" data-pb-popup-close aria-label="Close popup">&times;</button>'
            .'<div class="pb-popup__content">'.$payload['html'].'</div>'
            .'</div></div>';

        return ['html' => $html, 'css' => $payload['css']];
    }

    public function renderBlocks(array $blocks, string &$css, string $path = ''): string
    {
        $html = '';

        foreach (array_values($blocks) as $index => $block) {
            if (! is_array($block)) {
                continue;
            }

            $type = is_string($block['type'] ?? null) ? $block['type'] : '';
            $props = is_array($block['props'] ?? null) ? $block['props'] : [];

            if ($type === '') {
                continue;
            }

            $currentPath = $path === '' ? (string) $index : $path.'-'.$index;
            $html .= $this->renderBlock($type, $props, $css, $currentPath);
        }

        return $html;
    }

    public function containsType(array $data, string $type): bool
    {
        return $this->valueContainsType($data, $type);
    }

    private function renderBlock(string $type, array $props, string &$css, string $path): string
    {
        $slug = $this->viewSlug($type);
        $inner = null;

        if ($type === 'PageContent') {
            $inner = view('pagebuilder::blocks.page-content', [
                'props' => $props,
                'context' => $this->context,
            ])->render();
        } elseif ($type === 'Loop') {
            $source = (string) ($props['source'] ?? 'pages');
            $items = is_array($this->context['loop_items'] ?? null)
                ? $this->context['loop_items']
                : $this->dynamic->resolve($source, $this->context);

            $inner = view('pagebuilder::blocks.loop', [
                'props' => $props,
                'items' => $items,
            ])->render();
        } elseif ($this->widgets->has($type)) {
            $widget = $this->widgets->get($type);
            $rendered = $widget->render($props);
            $inner = is_string($rendered) ? $rendered : $rendered->render();
        } elseif ($type === 'Container') {
            $children = is_array($props['items'] ?? null) ? $props['items'] : [];
            $childHtml = $this->renderBlocks($children, $css, $path);
            $inner = view('pagebuilder::blocks.container', [
                'props' => $props,
                'children' => $childHtml,
                'pageSlug' => $this->pageSlug,
                'context' => $this->context,
            ])->render();
        } else {
            $candidate = 'pagebuilder::blocks.'.$slug;

            if (! view()->exists($candidate)) {
                return '';
            }

            $slots = [];

            foreach ($props as $propName => $value) {
                if (is_string($propName) && $this->isBlockList($value)) {
                    $slots[$propName] = $this->renderBlocks($value, $css, $path.'-'.$propName);
                }
            }

            $inner = view($candidate, [
                'props' => $props,
                'slots' => $slots,
                'pageSlug' => $this->pageSlug,
                'context' => $this->context,
            ])->render();
        }

        $css .= BlockStyle::css($props, $type);

        $id = BlockStyle::elementId($props, $type);
        $customClass = BlockStyle::cssClass($props);
        $classes = trim('pb-block pb-block--'.$type.' '.$customClass);

        return '<div id="'.e($id).'" class="'.e($classes).'" data-pb-type="'.e($type).'">'.$inner.'</div>';
    }

    private function isBlockList(mixed $value): bool
    {
        if (! is_array($value) || $value === [] || ! array_is_list($value)) {
            return false;
        }

        foreach ($value as $item) {
            if (! is_array($item) || ! is_string($item['type'] ?? null)) {
                return false;
            }
        }

        return true;
    }

    private function valueContainsType(mixed $value, string $type): bool
    {
        if (! is_array($value)) {
            return false;
        }

        if (is_string($value['type'] ?? null) && $value['type'] === $type) {
            return true;
        }

        foreach ($value as $item) {
            if (is_array($item) && $this->valueContainsType($item, $type)) {
                return true;
            }
        }

        return false;
    }

    private function viewSlug(string $type): string
    {
        $slug = preg_replace('/(?<!^)[A-Z]/', '-$0', $type) ?? $type;

        return strtolower(preg_replace('/[^A-Za-z0-9-]/', '', $slug) ?? $slug);
    }
}
