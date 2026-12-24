import type { Field } from '@puckeditor/core';

export type StyleGroup = {
    spacing?: { margin?: string; padding?: string };
    size?: { width?: string; maxWidth?: string; minHeight?: string };
    typography?: {
        fontFamily?: string;
        fontSize?: string;
        fontWeight?: string;
        lineHeight?: string;
        letterSpacing?: string;
    };
    color?: { text?: string; link?: string; hover?: string };
    background?: { color?: string; gradient?: string; image?: string };
    border?: { width?: string; style?: string; color?: string; radius?: string; shadow?: string };
};

export type BlockStyleValue = StyleGroup & {
    tablet?: StyleGroup;
    mobile?: StyleGroup;
};

export type AdvancedValue = {
    zIndex?: string;
    cssClass?: string;
    elementId?: string;
    hideDesktop?: string;
    hideTablet?: string;
    hideMobile?: string;
};

export type DesignSettings = {
    colors?: { primary?: string; text?: string };
    fonts?: { base?: string };
};

export function defaultStyle(): BlockStyleValue {
    return {
        spacing: { margin: '', padding: '' },
        size: { width: '', maxWidth: '', minHeight: '' },
        typography: { fontFamily: '', fontSize: '', fontWeight: '', lineHeight: '', letterSpacing: '' },
        color: { text: '', link: '', hover: '' },
        background: { color: '', gradient: '', image: '' },
        border: { width: '', style: '', color: '', radius: '', shadow: '' },
        tablet: {},
        mobile: {},
    };
}

export function defaultAdvanced(): AdvancedValue {
    return {
        zIndex: '',
        cssClass: '',
        elementId: '',
        hideDesktop: 'no',
        hideTablet: 'no',
        hideMobile: 'no',
    };
}

const textField = (label: string, placeholder?: string): Field => ({ type: 'text', label, placeholder });
const yesNoField = (label: string): Field => ({
    type: 'radio',
    label,
    options: [
        { label: 'No', value: 'no' },
        { label: 'Yes', value: 'yes' },
    ],
});

const styleGroupFields = (): Record<string, Field> => ({
    spacing: {
        type: 'object',
        label: 'Spacing',
        collapsible: true,
        defaultExpanded: false,
        objectFields: {
            margin: textField('Margin', '0px or 8px 16px'),
            padding: textField('Padding', '0px or 8px 16px'),
        },
    },
    size: {
        type: 'object',
        label: 'Size',
        collapsible: true,
        defaultExpanded: false,
        objectFields: {
            width: textField('Width', '100%, 320px, auto'),
            maxWidth: textField('Max width', '960px'),
            minHeight: textField('Min height', '120px'),
        },
    },
    typography: {
        type: 'object',
        label: 'Typography',
        collapsible: true,
        defaultExpanded: false,
        objectFields: {
            fontFamily: textField('Font family', 'Inter, sans-serif'),
            fontSize: textField('Font size', '16px'),
            fontWeight: textField('Font weight', '400 or 600'),
            lineHeight: textField('Line height', '1.5'),
            letterSpacing: textField('Letter spacing', '0.02em'),
        },
    },
    color: {
        type: 'object',
        label: 'Color',
        collapsible: true,
        defaultExpanded: false,
        objectFields: {
            text: textField('Text color', '#1a1a1a'),
            link: textField('Link color', '#1f5fd1'),
            hover: textField('Link hover color', '#1a4ea8'),
        },
    },
    background: {
        type: 'object',
        label: 'Background',
        collapsible: true,
        defaultExpanded: false,
        objectFields: {
            color: textField('Color', '#ffffff'),
            gradient: textField('Gradient', 'linear-gradient(90deg, #ffffff, #eeeeee)'),
            image: textField('Image URL', 'https://...'),
        },
    },
    border: {
        type: 'object',
        label: 'Border',
        collapsible: true,
        defaultExpanded: false,
        objectFields: {
            width: textField('Width', '1px'),
            style: {
                type: 'select',
                label: 'Style',
                options: ['solid', 'dashed', 'dotted', 'double', 'none'].map((value) => ({
                    label: value,
                    value,
                })),
            },
            color: textField('Color', '#d6d6d6'),
            radius: textField('Radius', '8px'),
            shadow: textField('Shadow', '0 4px 12px rgba(0, 0, 0, 0.1)'),
        },
    },
});

export const styleField = {
    type: 'object',
    label: 'Style',
    collapsible: true,
    defaultExpanded: false,
    objectFields: {
        ...styleGroupFields(),
        tablet: {
            type: 'object',
            label: 'Tablet overrides',
            collapsible: true,
            defaultExpanded: false,
            objectFields: styleGroupFields(),
        },
        mobile: {
            type: 'object',
            label: 'Mobile overrides',
            collapsible: true,
            defaultExpanded: false,
            objectFields: styleGroupFields(),
        },
    },
} as Field;

export const advancedField = {
    type: 'object',
    label: 'Advanced',
    collapsible: true,
    defaultExpanded: false,
    objectFields: {
        zIndex: textField('Z-index', '1'),
        cssClass: textField('CSS class', 'my-class'),
        elementId: textField('Element ID', 'my-block'),
        hideDesktop: yesNoField('Hide on desktop'),
        hideTablet: yesNoField('Hide on tablet'),
        hideMobile: yesNoField('Hide on mobile'),
    },
} as Field;

const sanitize = (value: unknown, max = 200): string => {
    if (typeof value !== 'string' && typeof value !== 'number') {
        return '';
    }

    return String(value)
        .trim()
        .replace(/[\r\n\0]/g, ' ')
        .replace(/[;{}<>]/g, '')
        .replace(/\/\*.*?\*\//g, '')
        .trim()
        .slice(0, max);
};

const safeColor = (value: unknown, fallback: string): string => {
    const color = sanitize(value, 100);

    if (color === '' || !/^[#A-Za-z0-9(),.%\s-]+$/.test(color)) {
        return fallback;
    }

    return color;
};

const mediaUrl = (value: unknown): string | null => {
    const url = sanitize(value).trim();

    if (url === '') {
        return null;
    }

    if (url.startsWith('/')) {
        return url;
    }

    return /^https?:\/\//i.test(url) ? url : null;
};

export function blockElementId(id: string | undefined, advanced: AdvancedValue | undefined, type: string): string {
    const custom = sanitize(advanced?.elementId).trim();

    if (/^[A-Za-z][A-Za-z0-9_-]{0,63}$/.test(custom)) {
        return custom;
    }

    const clean = sanitize(id).replace(/[^A-Za-z0-9_-]/g, '').slice(0, 64);

    if (clean !== '') {
        return `pb-${clean}`;
    }

    const fallback = sanitize(type).replace(/[^A-Za-z0-9_-]/g, '').toLowerCase();

    return `pb-${fallback || 'block'}`;
}

export function blockCssClass(advanced: AdvancedValue | undefined): string {
    const raw = sanitize(advanced?.cssClass).trim();

    if (raw === '') {
        return '';
    }

    const tokens = raw
        .split(/[^A-Za-z0-9_-]+/)
        .filter((token) => token !== '')
        .map((token) => token.slice(0, 64));

    return Array.from(new Set(tokens)).slice(0, 5).join(' ');
}

const declarations = (style: StyleGroup): string[] => {
    const out: string[] = [];

    const add = (property: string, value: unknown) => {
        const clean = sanitize(value);

        if (clean !== '') {
            out.push(`${property}:${clean}`);
        }
    };

    const spacing = style.spacing ?? {};
    add('margin', spacing.margin);
    add('padding', spacing.padding);

    const size = style.size ?? {};
    add('width', size.width);
    add('max-width', size.maxWidth);
    add('min-height', size.minHeight);

    const typography = style.typography ?? {};
    add('font-family', typography.fontFamily);
    add('font-size', typography.fontSize);
    add('font-weight', typography.fontWeight);
    add('line-height', typography.lineHeight);
    add('letter-spacing', typography.letterSpacing);

    const color = style.color ?? {};
    add('color', color.text);

    const background = style.background ?? {};
    add('background-color', background.color);

    const gradient = sanitize(background.gradient, 300);

    if (gradient !== '' && /^(linear|radial|conic)-gradient\(/i.test(gradient)) {
        out.push(`background-image:${gradient}`);
    }

    const image = mediaUrl(background.image);

    if (image !== null) {
        out.push(`background-image:url("${image}")`);
        out.push('background-size:cover');
        out.push('background-position:center');
    }

    const border = style.border ?? {};
    add('border-width', border.width);

    const borderStyle = sanitize(border.style);

    if (['solid', 'dashed', 'dotted', 'double', 'none'].includes(borderStyle)) {
        out.push(`border-style:${borderStyle}`);
    }

    add('border-color', border.color);
    add('border-radius', border.radius);
    add('box-shadow', border.shadow);

    return out;
};

export function buildBlockCss(
    props: { id?: string; style?: BlockStyleValue; advanced?: AdvancedValue },
    type = 'block',
): string {
    const style = props.style ?? {};
    const advanced = props.advanced ?? {};
    const selector = `#${blockElementId(props.id, advanced, type)}`;
    let css = '';

    const base = declarations(style);

    if (base.length > 0) {
        css += `${selector}{${base.join(';')};}`;
    }

    const zIndex = sanitize(advanced.zIndex, 20);

    if (zIndex !== '' && /^-?\d+$/.test(zIndex)) {
        css += `${selector}{z-index:${zIndex};}`;
    }

    const link = sanitize(style.color?.link);
    const hover = sanitize(style.color?.hover);

    if (link !== '') {
        css += `${selector} a{color:${link};}`;
    }

    if (hover !== '') {
        css += `${selector} a:hover{color:${hover};}`;
    }

    const devices: Array<[string, string]> = [
        ['tablet', '1024px'],
        ['mobile', '640px'],
    ];

    for (const [device, maxWidth] of devices) {
        const override = (style as Record<string, StyleGroup | undefined>)[device] ?? {};
        const list = declarations(override);

        if (list.length > 0) {
            css += `@media (max-width: ${maxWidth}){${selector}{${list.join(';')};}}`;
        }
    }

    const hides: Array<[keyof AdvancedValue, string]> = [
        ['hideDesktop', '@media (min-width: 1025px)'],
        ['hideTablet', '@media (min-width: 641px) and (max-width: 1024px)'],
        ['hideMobile', '@media (max-width: 640px)'],
    ];

    for (const [key, media] of hides) {
        if (advanced[key] === 'yes') {
            css += `${media}{${selector}{display:none !important;}}`;
        }
    }

    return css;
}

export function designCss(design: DesignSettings | undefined): string {
    const primary = safeColor(design?.colors?.primary, '#1f5fd1');
    const text = safeColor(design?.colors?.text, '#1a1a1a');
    const font = sanitize(design?.fonts?.base, 150) || 'system-ui, -apple-system, "Segoe UI", sans-serif';

    return `:root{--pb-color-primary:${primary};--pb-color-text:${text};--pb-font-base:${font};}`;
}

function walkSlots(value: unknown, visit: (blocks: unknown[]) => void): void {
    if (Array.isArray(value)) {
        if (
            value.length > 0 &&
            value.every(
                (item) => item !== null && typeof item === 'object' && typeof (item as { type?: unknown }).type === 'string',
            )
        ) {
            visit(value);
        } else {
            value.forEach((item) => walkSlots(item, visit));
        }

        return;
    }

    if (value !== null && typeof value === 'object') {
        Object.values(value).forEach((item) => walkSlots(item, visit));
    }
}

export function buildPageCss(data: unknown, design?: DesignSettings): string {
    let css = design ? designCss(design) : '';

    const walk = (blocks: unknown[]) => {
        for (const block of blocks) {
            if (block === null || typeof block !== 'object') {
                continue;
            }

            const record = block as { type?: unknown; props?: Record<string, unknown> };
            const type = typeof record.type === 'string' ? record.type : '';
            const props = record.props ?? {};

            if (type === '') {
                continue;
            }

            walkSlots(props, walk);

            css += buildBlockCss(
                props as { id?: string; style?: BlockStyleValue; advanced?: AdvancedValue },
                type,
            );
        }
    };

    const root = data as { content?: unknown; zones?: unknown } | null | undefined;

    if (Array.isArray(root?.content)) {
        walk(root.content);
    }

    if (root?.zones && typeof root.zones === 'object') {
        Object.values(root.zones).forEach((zone) => {
            if (Array.isArray(zone)) {
                walk(zone);
            }
        });
    }

    return css;
}
