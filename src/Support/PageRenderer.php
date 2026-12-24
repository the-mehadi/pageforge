<?php

namespace Pageforge\PageBuilder\Support;

use Pageforge\PageBuilder\Models\Page;
use Pageforge\PageBuilder\Models\Setting;
use Pageforge\PageBuilder\Widgets\WidgetRegistry;

class PageRenderer
{
    public function __construct(
        private readonly WidgetRegistry $widgets,
    ) {}

    public function render(Page $page): array
    {
        $data = $page->publishedData();
        $design = Setting::getValue('design', []);
        $css = BlockStyle::designCss($design);
        $html = $this->renderBlocks(is_array($data['content'] ?? null) ? $data['content'] : [], $css);

        return [
            'html' => $html,
            'css' => $css,
        ];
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

    private function renderBlock(string $type, array $props, string &$css, string $path): string
    {
        $slug = $this->viewSlug($type);
        $inner = null;

        if ($this->widgets->has($type)) {
            $widget = $this->widgets->get($type);
            $rendered = $widget->render($props);
            $inner = is_string($rendered) ? $rendered : $rendered->render();
        } elseif ($type === 'Container') {
            $children = is_array($props['items'] ?? null) ? $props['items'] : [];
            $childHtml = $this->renderBlocks($children, $css, $path);
            $inner = view('pagebuilder::blocks.container', [
                'props' => $props,
                'children' => $childHtml,
            ])->render();
        } else {
            $candidate = 'pagebuilder::blocks.'.$slug;

            if (! view()->exists($candidate)) {
                return '';
            }

            $inner = view($candidate, ['props' => $props])->render();
        }

        $css .= BlockStyle::css($props, $type);

        $id = BlockStyle::elementId($props, $type);
        $customClass = BlockStyle::cssClass($props);
        $classes = trim('pb-block pb-block--'.$type.' '.$customClass);

        return '<div id="'.e($id).'" class="'.e($classes).'" data-pb-type="'.e($type).'">'.$inner.'</div>';
    }

    private function viewSlug(string $type): string
    {
        $slug = preg_replace('/(?<!^)[A-Z]/', '-$0', $type) ?? $type;

        return strtolower(preg_replace('/[^A-Za-z0-9-]/', '', $slug) ?? $slug);
    }
}
