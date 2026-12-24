import type { ComponentConfig, Config, Field, Slot } from '@puckeditor/core';
import { createElement, type CSSProperties, type ReactNode } from 'react';
import { CustomWidgetPreview } from '../CustomWidgetPreview';
import { Block } from './Block';
import {
    advancedField,
    defaultAdvanced,
    defaultStyle,
    styleField,
    type AdvancedValue,
    type BlockStyleValue,
} from './style';

const HEADING_TAGS = ['h1', 'h2', 'h3', 'h4', 'h5', 'h6'] as const;
const ALIGNMENTS = [
    { label: 'Left', value: 'left' },
    { label: 'Center', value: 'center' },
    { label: 'Right', value: 'right' },
];
const VIDEO_RATIOS = ['16:9', '4:3', '1:1'];
const ICON_NAMES = ['star', 'check', 'arrow-right', 'heart', 'mail', 'phone'];

const ICON_PATHS: Record<string, ReactNode> = {
    star: <path d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2z" />,
    check: <path d="M20 6L9 17l-5-5" />,
    'arrow-right': (
        <>
            <path d="M5 12h14" />
            <path d="M13 6l6 6-6 6" />
        </>
    ),
    heart: (
        <path d="M20.8 4.6a5.5 5.5 0 0 0-7.8 0L12 5.6l-1-1a5.5 5.5 0 0 0-7.8 7.8l1 1L12 21l7.8-7.6 1-1a5.5 5.5 0 0 0 0-7.8z" />
    ),
    mail: (
        <>
            <rect x="2" y="4" width="20" height="16" rx="2" />
            <path d="M22 6l-10 7L2 6" />
        </>
    ),
    phone: (
        <path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72c.13.96.36 1.9.7 2.81a2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45c.89.34 1.83.57 2.81.7A2 2 0 0 1 22 16.92z" />
    ),
};

const alignClass = (alignment: string) =>
    `pb-align-${['left', 'center', 'right'].includes(alignment) ? alignment : 'left'}`;

const safeLink = (value: string): string => {
    const link = (value ?? '').trim();

    if (link === '' || link.startsWith('/') || link.startsWith('#')) {
        return link || '#';
    }

    return /^(https?:|mailto:|tel:)/i.test(link) ? link : '#';
};

const safeMediaUrl = (value: string): string | null => {
    const url = (value ?? '').trim();

    if (url === '') {
        return null;
    }

    if (url.startsWith('/')) {
        return url;
    }

    return /^https?:\/\//i.test(url) ? url : null;
};

const embedVideoUrl = (value: string): string | null => {
    const raw = (value ?? '').trim();

    if (raw === '') {
        return null;
    }

    let parsed: URL;

    try {
        parsed = new URL(raw);
    } catch {
        return null;
    }

    if (!/^https?:$/i.test(parsed.protocol)) {
        return null;
    }

    const host = parsed.hostname.toLowerCase().replace(/^(www\.|m\.)/, '');
    const idPattern = /^[A-Za-z0-9_-]{6,}$/;

    if (host === 'youtu.be') {
        const id = parsed.pathname.split('/').filter(Boolean)[0];
        return id && idPattern.test(id) ? `https://www.youtube.com/embed/${id}` : null;
    }

    if (host === 'youtube.com' || host === 'youtube-nocookie.com') {
        if (parsed.pathname === '/watch') {
            const id = parsed.searchParams.get('v');
            return id && idPattern.test(id) ? `https://www.youtube.com/embed/${id}` : null;
        }

        const match = parsed.pathname.match(/^\/(embed|shorts)\/([A-Za-z0-9_-]{6,})/);

        if (match) {
            return `https://www.youtube.com/embed/${match[2]}`;
        }

        return null;
    }

    if (host === 'vimeo.com') {
        const id = parsed.pathname.split('/').filter(Boolean)[0];
        return id && /^\d+$/.test(id) ? `https://player.vimeo.com/video/${id}` : null;
    }

    if (host === 'player.vimeo.com') {
        const match = parsed.pathname.match(/^\/video\/(\d+)/);
        return match ? `https://player.vimeo.com/video/${match[1]}` : null;
    }

    return null;
};

const CONTAINER_JUSTIFY: Record<string, string> = {
    start: 'flex-start',
    center: 'center',
    end: 'flex-end',
    'space-between': 'space-between',
};

const CONTAINER_ALIGN: Record<string, string> = {
    stretch: 'stretch',
    start: 'flex-start',
    center: 'center',
    end: 'flex-end',
};

const iconNode = (name: string, size: number, color: string): ReactNode => {
    const key = ICON_NAMES.includes(name) ? name : 'star';

    return (
        <span className="pb-icon" style={{ width: size, height: size, color }}>
            <svg
                viewBox="0 0 24 24"
                fill="none"
                stroke="currentColor"
                strokeWidth={2}
                strokeLinecap="round"
                strokeLinejoin="round"
                aria-hidden="true"
            >
                {ICON_PATHS[key]}
            </svg>
        </span>
    );
};

const baseFields = (): Record<string, Field> => ({
    style: styleField,
    advanced: advancedField,
});

const baseDefaults = (): { style: BlockStyleValue; advanced: AdvancedValue } => ({
    style: defaultStyle(),
    advanced: defaultAdvanced(),
});

type BaseProps = {
    style?: BlockStyleValue;
    advanced?: AdvancedValue;
};

type HeadingProps = BaseProps & {
    text: string;
    tag: string;
    alignment: string;
    color: string;
};

type TextProps = BaseProps & {
    content: string;
    alignment: string;
};

type ButtonProps = BaseProps & {
    text: string;
    link: string;
    newTab: string;
    variant: string;
    size: string;
};

type SpacerProps = BaseProps & {
    height: number;
};

type ContainerProps = BaseProps & {
    direction: string;
    justify: string;
    align: string;
    gap: number;
    width: string;
    background: string;
    items: Slot;
};

type ImageProps = BaseProps & {
    src: string;
    alt: string;
    width: number;
    alignment: string;
    link: string;
};

type VideoProps = BaseProps & {
    url: string;
    ratio: string;
    lazy: string;
};

type DividerProps = BaseProps & {
    color: string;
    thickness: number;
    width: number;
    lineStyle: string;
};

type IconProps = BaseProps & {
    icon: string;
    size: number;
    color: string;
};

type IconBoxProps = BaseProps & {
    icon: string;
    title: string;
    text: string;
    alignment: string;
    size: number;
};

type GalleryItem = {
    src: string;
    alt: string;
};

type GalleryProps = BaseProps & {
    images: GalleryItem[];
    columns: string;
    gap: number;
};

const Heading: ComponentConfig<HeadingProps> = {
    label: 'Heading',
    fields: {
        text: { type: 'text', label: 'Text', contentEditable: true },
        tag: {
            type: 'select',
            label: 'Tag',
            options: HEADING_TAGS.map((tag) => ({ label: tag.toUpperCase(), value: tag })),
        },
        alignment: { type: 'radio', label: 'Alignment', options: ALIGNMENTS },
        color: { type: 'text', label: 'Color' },
        ...baseFields(),
    },
    defaultProps: {
        text: 'Your heading',
        tag: 'h2',
        alignment: 'left',
        color: '',
        ...baseDefaults(),
    },
    render: ({ id, text, tag, alignment, color, advanced }) => {
        const tagName = (HEADING_TAGS as readonly string[]).includes(tag) ? tag : 'h2';

        return (
            <Block type="Heading" id={id} advanced={advanced}>
                {createElement(
                    tagName,
                    {
                        className: `pb-heading ${alignClass(alignment)}`,
                        style: color ? { color } : undefined,
                    },
                    text,
                )}
            </Block>
        );
    },
};

const Text: ComponentConfig<TextProps> = {
    label: 'Text',
    fields: {
        content: { type: 'textarea', label: 'Content', contentEditable: true },
        alignment: { type: 'radio', label: 'Alignment', options: ALIGNMENTS },
        ...baseFields(),
    },
    defaultProps: {
        content: 'Write something here.',
        alignment: 'left',
        ...baseDefaults(),
    },
    render: ({ id, content, alignment, advanced }) => (
        <Block type="Text" id={id} advanced={advanced}>
            <p className={`pb-text ${alignClass(alignment)}`}>{content}</p>
        </Block>
    ),
};

const Image: ComponentConfig<ImageProps> = {
    label: 'Image',
    fields: {
        src: { type: 'text', label: 'Image URL' },
        alt: { type: 'text', label: 'Alt text' },
        width: { type: 'number', label: 'Width (%)', min: 1, max: 100, step: 5 },
        alignment: { type: 'radio', label: 'Alignment', options: ALIGNMENTS },
        link: { type: 'text', label: 'Link' },
        ...baseFields(),
    },
    defaultProps: {
        src: '',
        alt: '',
        width: 100,
        alignment: 'center',
        link: '',
        ...baseDefaults(),
    },
    render: ({ id, src, alt, width, alignment, link, advanced }) => {
        const url = safeMediaUrl(src);
        const widthPct = Number.isFinite(width) ? Math.min(Math.max(width, 1), 100) : 100;
        const image = url ? (
            <img src={url} alt={alt ?? ''} style={{ width: `${widthPct}%` }} loading="lazy" />
        ) : (
            <div className="pb-image__placeholder" aria-hidden="true">No image</div>
        );
        const href = safeLink(link ?? '');
        const hasLink = (link ?? '').trim() !== '' && href !== '#';

        return (
            <Block type="Image" id={id} advanced={advanced}>
                <div className={`pb-image ${alignClass(alignment)}`}>
                    {hasLink ? <a href={href}>{image}</a> : image}
                </div>
            </Block>
        );
    },
};

const Button: ComponentConfig<ButtonProps> = {
    label: 'Button',
    fields: {
        text: { type: 'text', label: 'Text' },
        link: { type: 'text', label: 'Link' },
        newTab: {
            type: 'radio',
            label: 'Open in new tab',
            options: [
                { label: 'No', value: 'no' },
                { label: 'Yes', value: 'yes' },
            ],
        },
        variant: {
            type: 'radio',
            label: 'Variant',
            options: [
                { label: 'Solid', value: 'solid' },
                { label: 'Outline', value: 'outline' },
            ],
        },
        size: {
            type: 'radio',
            label: 'Size',
            options: [
                { label: 'Small', value: 'small' },
                { label: 'Medium', value: 'medium' },
                { label: 'Large', value: 'large' },
            ],
        },
        ...baseFields(),
    },
    defaultProps: {
        text: 'Click here',
        link: '#',
        newTab: 'no',
        variant: 'solid',
        size: 'medium',
        ...baseDefaults(),
    },
    render: ({ id, text, link, newTab, variant, size, advanced }) => {
        const href = safeLink(link);
        const classes = [
            'pb-button',
            `pb-button--${['solid', 'outline'].includes(variant) ? variant : 'solid'}`,
            `pb-button--${['small', 'medium', 'large'].includes(size) ? size : 'medium'}`,
        ].join(' ');
        const opensNewTab = newTab === 'yes';

        return (
            <Block type="Button" id={id} advanced={advanced}>
                <a
                    className={classes}
                    href={href}
                    {...(opensNewTab ? { target: '_blank', rel: 'noopener noreferrer' } : {})}
                >
                    {text}
                </a>
            </Block>
        );
    },
};

const Video: ComponentConfig<VideoProps> = {
    label: 'Video',
    fields: {
        url: { type: 'text', label: 'YouTube or Vimeo URL' },
        ratio: {
            type: 'radio',
            label: 'Aspect ratio',
            options: VIDEO_RATIOS.map((value) => ({ label: value, value })),
        },
        lazy: {
            type: 'radio',
            label: 'Lazy load',
            options: [
                { label: 'Yes', value: 'yes' },
                { label: 'No', value: 'no' },
            ],
        },
        ...baseFields(),
    },
    defaultProps: {
        url: '',
        ratio: '16:9',
        lazy: 'yes',
        ...baseDefaults(),
    },
    render: ({ id, url, ratio, lazy, advanced }) => {
        const embed = embedVideoUrl(url);
        const ratioValue = VIDEO_RATIOS.includes(ratio) ? ratio : '16:9';

        return (
            <Block type="Video" id={id} advanced={advanced}>
                <div className="pb-video" style={{ aspectRatio: ratioValue.replace(':', ' / ') }}>
                    {embed ? (
                        <iframe
                            src={embed}
                            title="Embedded video"
                            allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share"
                            allowFullScreen
                            loading={lazy === 'no' ? 'eager' : 'lazy'}
                        />
                    ) : (
                        <div className="pb-video__placeholder">YouTube or Vimeo video</div>
                    )}
                </div>
            </Block>
        );
    },
};

const Container: ComponentConfig<ContainerProps> = {
    label: 'Container',
    fields: {
        direction: {
            type: 'radio',
            label: 'Direction',
            options: [
                { label: 'Column', value: 'column' },
                { label: 'Row', value: 'row' },
            ],
        },
        justify: {
            type: 'select',
            label: 'Justify',
            options: [
                { label: 'Start', value: 'start' },
                { label: 'Center', value: 'center' },
                { label: 'End', value: 'end' },
                { label: 'Space between', value: 'space-between' },
            ],
        },
        align: {
            type: 'select',
            label: 'Align',
            options: [
                { label: 'Stretch', value: 'stretch' },
                { label: 'Start', value: 'start' },
                { label: 'Center', value: 'center' },
                { label: 'End', value: 'end' },
            ],
        },
        gap: { type: 'number', label: 'Gap (px)', min: 0, max: 120, step: 4 },
        width: {
            type: 'radio',
            label: 'Width',
            options: [
                { label: 'Boxed', value: 'boxed' },
                { label: 'Full', value: 'full' },
            ],
        },
        background: { type: 'text', label: 'Background color' },
        items: { type: 'slot', label: 'Content' },
        ...baseFields(),
    },
    defaultProps: {
        direction: 'column',
        justify: 'start',
        align: 'stretch',
        gap: 16,
        width: 'boxed',
        background: '',
        items: [],
        ...baseDefaults(),
    },
    render: ({ id, direction, justify, align, gap, width, background, items, advanced }) => {
        const gapPx = Number.isFinite(gap) ? Math.min(Math.max(gap, 0), 120) : 16;
        const flexDirection: 'row' | 'column' = direction === 'row' ? 'row' : 'column';
        const slotStyle = {
            display: 'flex',
            flexDirection,
            justifyContent: CONTAINER_JUSTIFY[justify] ?? 'flex-start',
            alignItems: CONTAINER_ALIGN[align] ?? 'stretch',
            gap: `${gapPx}px`,
        } as CSSProperties;

        return (
            <Block type="Container" id={id} advanced={advanced}>
                <div
                    className={`pb-container ${width === 'full' ? 'pb-container--full' : 'pb-container--boxed'}`}
                    style={background ? { background } : undefined}
                >
                    {items({ className: 'pb-container__items', style: slotStyle })}
                </div>
            </Block>
        );
    },
};

const Spacer: ComponentConfig<SpacerProps> = {
    label: 'Spacer',
    fields: {
        height: { type: 'number', label: 'Height (px)', min: 0, max: 400, step: 4 },
        ...baseFields(),
    },
    defaultProps: {
        height: 40,
        ...baseDefaults(),
    },
    render: ({ id, height, advanced }) => {
        const px = Number.isFinite(height) ? Math.min(Math.max(height, 0), 400) : 40;

        return (
            <Block type="Spacer" id={id} advanced={advanced}>
                <div className="pb-spacer" style={{ height: `${px}px` }} aria-hidden="true" />
            </Block>
        );
    },
};

const Divider: ComponentConfig<DividerProps> = {
    label: 'Divider',
    fields: {
        color: { type: 'text', label: 'Color' },
        thickness: { type: 'number', label: 'Thickness (px)', min: 1, max: 20, step: 1 },
        width: { type: 'number', label: 'Width (%)', min: 1, max: 100, step: 5 },
        lineStyle: {
            type: 'radio',
            label: 'Style',
            options: [
                { label: 'Solid', value: 'solid' },
                { label: 'Dashed', value: 'dashed' },
                { label: 'Dotted', value: 'dotted' },
            ],
        },
        ...baseFields(),
    },
    defaultProps: {
        color: '#cccccc',
        thickness: 2,
        width: 100,
        lineStyle: 'solid',
        ...baseDefaults(),
    },
    render: ({ id, color, thickness, width, lineStyle, advanced }) => {
        const px = Number.isFinite(thickness) ? Math.min(Math.max(thickness, 1), 20) : 2;
        const widthPct = Number.isFinite(width) ? Math.min(Math.max(width, 1), 100) : 100;
        const borderStyle = ['solid', 'dashed', 'dotted'].includes(lineStyle) ? lineStyle : 'solid';
        const safeColor = /^[#A-Za-z0-9(),.%\s-]+$/.test(color ?? '') && (color ?? '').trim() !== ''
            ? color
            : '#cccccc';

        return (
            <Block type="Divider" id={id} advanced={advanced}>
                <div
                    className="pb-divider"
                    style={{ borderTop: `${px}px ${borderStyle} ${safeColor}`, width: `${widthPct}%` }}
                />
            </Block>
        );
    },
};

const Icon: ComponentConfig<IconProps> = {
    label: 'Icon',
    fields: {
        icon: {
            type: 'select',
            label: 'Icon',
            options: ICON_NAMES.map((name) => ({ label: name, value: name })),
        },
        size: { type: 'number', label: 'Size (px)', min: 12, max: 96, step: 4 },
        color: { type: 'text', label: 'Color' },
        ...baseFields(),
    },
    defaultProps: {
        icon: 'star',
        size: 32,
        color: '',
        ...baseDefaults(),
    },
    render: ({ id, icon, size, color, advanced }) => {
        const px = Number.isFinite(size) ? Math.min(Math.max(size, 12), 96) : 32;

        return (
            <Block type="Icon" id={id} advanced={advanced}>
                {iconNode(icon, px, color || 'var(--pb-color-primary)')}
            </Block>
        );
    },
};

const IconBox: ComponentConfig<IconBoxProps> = {
    label: 'Icon Box',
    fields: {
        icon: {
            type: 'select',
            label: 'Icon',
            options: ICON_NAMES.map((name) => ({ label: name, value: name })),
        },
        title: { type: 'text', label: 'Title' },
        text: { type: 'textarea', label: 'Text' },
        alignment: { type: 'radio', label: 'Alignment', options: ALIGNMENTS },
        size: { type: 'number', label: 'Icon size (px)', min: 12, max: 96, step: 4 },
        ...baseFields(),
    },
    defaultProps: {
        icon: 'star',
        title: 'Icon box title',
        text: 'Add a short description here.',
        alignment: 'left',
        size: 40,
        ...baseDefaults(),
    },
    render: ({ id, icon, title, text, alignment, size, advanced }) => {
        const px = Number.isFinite(size) ? Math.min(Math.max(size, 12), 96) : 40;

        return (
            <Block type="IconBox" id={id} advanced={advanced}>
                <div className={`pb-icon-box ${alignClass(alignment)}`}>
                    {iconNode(icon, px, 'var(--pb-color-primary)')}
                    <h3 className="pb-icon-box__title">{title}</h3>
                    <p className="pb-icon-box__text">{text}</p>
                </div>
            </Block>
        );
    },
};

const Gallery: ComponentConfig<GalleryProps> = {
    label: 'Gallery',
    fields: {
        images: {
            type: 'array',
            label: 'Images',
            arrayFields: {
                src: { type: 'text', label: 'Image URL' },
                alt: { type: 'text', label: 'Alt text' },
            },
            defaultItemProps: { src: '', alt: '' },
            getItemSummary: (item: GalleryItem) => item?.src || 'Image',
        },
        columns: {
            type: 'radio',
            label: 'Columns',
            options: [
                { label: '2', value: '2' },
                { label: '3', value: '3' },
                { label: '4', value: '4' },
            ],
        },
        gap: { type: 'number', label: 'Gap (px)', min: 0, max: 64, step: 4 },
        ...baseFields(),
    },
    defaultProps: {
        images: [],
        columns: '3',
        gap: 12,
        ...baseDefaults(),
    },
    render: ({ id, images, columns, gap, advanced }) => {
        const items = (Array.isArray(images) ? images : [])
            .map((item) => ({ src: safeMediaUrl(item?.src ?? ''), alt: (item?.alt ?? '').slice(0, 255) }))
            .filter((item): item is { src: string; alt: string } => item.src !== null);
        const cols = ['2', '3', '4'].includes(columns) ? columns : '3';
        const gapPx = Number.isFinite(gap) ? Math.min(Math.max(gap, 0), 64) : 12;

        return (
            <Block type="Gallery" id={id} advanced={advanced}>
                {items.length > 0 ? (
                    <div className={`pb-gallery pb-gallery--cols-${cols}`} style={{ gap: `${gapPx}px` }}>
                        {items.map((item, index) => (
                            <figure className="pb-gallery__item" key={`${item.src}-${index}`}>
                                <img src={item.src} alt={item.alt} loading="lazy" />
                            </figure>
                        ))}
                    </div>
                ) : (
                    <div className="pb-gallery__placeholder">Gallery</div>
                )}
            </Block>
        );
    },
};

export type CustomWidgetDefinition = {
    type: string;
    label: string;
    category?: string;
    fields?: Record<string, unknown>;
    defaultProps?: Record<string, unknown>;
};

export type WidgetPreviewFn = (type: string, props: Record<string, unknown>) => Promise<string>;

export function createPuckConfig(
    customWidgets: CustomWidgetDefinition[] = [],
    requestPreview?: WidgetPreviewFn,
): Config {
    const components: Record<string, ComponentConfig<any>> = {
        Container,
        Heading,
        Text,
        Image,
        Button,
        Video,
        Divider,
        Icon,
        IconBox,
        Gallery,
        Spacer,
    };

    const categories: Record<string, { title: string; components: string[] }> = {
        content: {
            title: 'Content',
            components: ['Heading', 'Text', 'Image', 'Button', 'Video', 'Divider', 'Icon', 'IconBox', 'Gallery'],
        },
        layout: {
            title: 'Layout',
            components: ['Container', 'Spacer'],
        },
    };

    for (const definition of customWidgets) {
        if (!definition || typeof definition.type !== 'string' || definition.type === '') {
            continue;
        }

        const categoryTitle = definition.category || 'Custom';
        const categoryKey = categoryTitle.toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/^-|-$/g, '') || 'custom';

        if (!categories[categoryKey]) {
            categories[categoryKey] = { title: categoryTitle, components: [] };
        }

        if (!categories[categoryKey].components.includes(definition.type)) {
            categories[categoryKey].components.push(definition.type);
        }

        components[definition.type] = {
            label: definition.label || definition.type,
            fields: {
                ...(definition.fields ?? {}),
                style: styleField,
                advanced: advancedField,
            } as Record<string, Field>,
            defaultProps: {
                ...(definition.defaultProps ?? {}),
                style: defaultStyle(),
                advanced: defaultAdvanced(),
            },
            render: ({ id, advanced, style: _style, puck: _puck, editMode: _editMode, ...rest }: Record<string, any>) => (
                <Block type={definition.type} id={id} advanced={advanced}>
                    <CustomWidgetPreview
                        type={definition.type}
                        props={{ ...rest, id }}
                        requestPreview={requestPreview}
                        fallbackLabel={definition.label || definition.type}
                    />
                </Block>
            ),
        } as ComponentConfig<any>;
    }

    return {
        categories,
        components,
        root: {
            render: ({ children }: { children: ReactNode }) => <div className="pb-page">{children}</div>,
        },
    } as unknown as Config;
}
