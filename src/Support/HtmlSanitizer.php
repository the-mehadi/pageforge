<?php

namespace Pageforge\PageBuilder\Support;

use DOMDocument;
use DOMElement;
use DOMNode;
use DOMText;
use DOMXPath;

class HtmlSanitizer
{
    private const ALLOWED_TAGS = [
        'p', 'br', 'strong', 'b', 'em', 'i', 'u', 's', 'ul', 'ol', 'li',
        'blockquote', 'h2', 'h3', 'h4', 'code', 'pre', 'a', 'span',
    ];

    private const DROP_TAGS = [
        'script', 'style', 'iframe', 'object', 'embed', 'form', 'input',
        'button', 'textarea', 'select', 'link', 'meta', 'svg', 'math',
    ];

    public static function sanitize(?string $html): string
    {
        $html = (string) $html;

        if (trim($html) === '') {
            return '';
        }

        $previous = libxml_use_internal_errors(true);
        $dom = new DOMDocument('1.0', 'UTF-8');
        $dom->loadHTML(
            '<?xml encoding="UTF-8"><div id="pb-sanitize-root">'.$html.'</div>',
            LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD,
        );
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        $root = (new DOMXPath($dom))->query('//*[@id="pb-sanitize-root"]')?->item(0);

        if (! $root) {
            return htmlspecialchars($html, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        }

        return self::renderChildren($root);
    }

    private static function renderChildren(DOMNode $node): string
    {
        $out = '';

        foreach ($node->childNodes as $child) {
            if ($child instanceof DOMText) {
                $out .= htmlspecialchars($child->nodeValue ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

                continue;
            }

            if (! $child instanceof DOMElement) {
                continue;
            }

            $tag = strtolower($child->tagName);

            if (in_array($tag, self::DROP_TAGS, true)) {
                continue;
            }

            if (! in_array($tag, self::ALLOWED_TAGS, true)) {
                $out .= self::renderChildren($child);

                continue;
            }

            if ($tag === 'br') {
                $out .= '<br>';

                continue;
            }

            $inner = self::renderChildren($child);

            if ($tag === 'a') {
                $href = self::safeHref($child->getAttribute('href'));

                if ($href === null) {
                    $out .= $inner;

                    continue;
                }

                $attrs = ' href="'.htmlspecialchars($href, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8').'"';
                $target = strtolower($child->getAttribute('target'));

                if ($target === '_blank') {
                    $attrs .= ' target="_blank" rel="noopener noreferrer"';
                }

                $out .= '<a'.$attrs.'>'.$inner.'</a>';

                continue;
            }

            $out .= '<'.$tag.'>'.$inner.'</'.$tag.'>';
        }

        return $out;
    }

    private static function safeHref(string $href): ?string
    {
        $href = trim($href);

        if ($href === '') {
            return null;
        }

        if (str_starts_with($href, '/') || str_starts_with($href, '#')) {
            return $href;
        }

        return preg_match('/^(https?:|mailto:|tel:)/i', $href) === 1 ? $href : null;
    }
}
