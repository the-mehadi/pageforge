const ALLOWED_TAGS = new Set([
    'p', 'br', 'strong', 'b', 'em', 'i', 'u', 's', 'ul', 'ol', 'li',
    'blockquote', 'h2', 'h3', 'h4', 'code', 'pre', 'a', 'span',
]);

const DROP_TAGS = new Set([
    'script', 'style', 'iframe', 'object', 'embed', 'form', 'input', 'button',
    'textarea', 'select', 'link', 'meta', 'svg', 'math',
]);

const sanitizeHref = (href: string): string | null => {
    const value = href.trim();

    if (value === '') {
        return null;
    }

    if (value.startsWith('/') || value.startsWith('#')) {
        return value;
    }

    return /^(https?:|mailto:|tel:)/i.test(value) ? value : null;
};

const unwrap = (element: Element): void => {
    const parent = element.parentNode;

    if (!parent) {
        return;
    }

    while (element.firstChild) {
        parent.insertBefore(element.firstChild, element);
    }

    parent.removeChild(element);
};

const cleanElement = (element: Element): void => {
    const children = Array.from(element.childNodes);

    for (const child of children) {
        if (child.nodeType === Node.TEXT_NODE) {
            continue;
        }

        if (!(child instanceof HTMLElement)) {
            child.parentNode?.removeChild(child);
            continue;
        }

        const tag = child.tagName.toLowerCase();

        if (DROP_TAGS.has(tag)) {
            child.remove();
            continue;
        }

        if (tag === 'a') {
            const href = child.getAttribute('href') ?? '';
            const target = (child.getAttribute('target') ?? '').toLowerCase();

            cleanElement(child);

            const safe = sanitizeHref(href);

            if (safe === null) {
                unwrap(child);
                continue;
            }

            Array.from(child.attributes).forEach((attribute) => child.removeAttribute(attribute.name));
            child.setAttribute('href', safe);

            if (target === '_blank') {
                child.setAttribute('target', '_blank');
                child.setAttribute('rel', 'noopener noreferrer');
            }

            continue;
        }

        if (!ALLOWED_TAGS.has(tag)) {
            cleanElement(child);
            unwrap(child);
            continue;
        }

        Array.from(child.attributes).forEach((attribute) => child.removeAttribute(attribute.name));
        cleanElement(child);
    }
};

export function sanitizeHtml(html: unknown): string {
    if (typeof html !== 'string') {
        return '';
    }

    const source = html.trim();

    if (source === '') {
        return '';
    }

    const doc = new DOMParser().parseFromString(`<div>${source}</div>`, 'text/html');
    const root = doc.body.firstElementChild;

    if (!root) {
        return '';
    }

    cleanElement(root);

    return root.innerHTML;
}
