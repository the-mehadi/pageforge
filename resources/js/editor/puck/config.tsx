import type { ComponentConfig, Config, Field, Slot } from '@puckeditor/core';
import { createElement, type CSSProperties, type ReactNode } from 'react';
import { CustomWidgetPreview } from '../CustomWidgetPreview';
import { MediaUrlField } from '../components/MediaUrlField';
import { sanitizeHtml } from '../sanitizeHtml';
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

const alignClass = (alignment: unknown) =>
    `pb-align-${typeof alignment === 'string' && ['left', 'center', 'right'].includes(alignment) ? alignment : 'left'}`;

const safeLink = (value: unknown): string => {
    const link = typeof value === 'string' ? value.trim() : '';

    if (link === '' || link.startsWith('/') || link.startsWith('#')) {
        return link || '#';
    }

    return /^(https?:|mailto:|tel:)/i.test(link) ? link : '#';
};

const safeMediaUrl = (value: unknown): string | null => {
    const url = typeof value === 'string' ? value.trim() : '';

    if (url === '') {
        return null;
    }

    if (url.startsWith('/')) {
        return url;
    }

    return /^https?:\/\//i.test(url) ? url : null;
};

const embedVideoUrl = (value: unknown): string | null => {
    const raw = typeof value === 'string' ? value.trim() : '';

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

const mediaUrlField = (label: string): Field =>
    ({
        type: 'custom',
        label,
        render: ({ value, onChange }: { value?: unknown; onChange: (next: string) => void }) => (
            <MediaUrlField
                value={typeof value === 'string' ? value : ''}
                onChange={(next) => onChange(next)}
                label={label}
            />
        ),
    }) as unknown as Field;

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
        content: { type: 'richtext', label: 'Content' },
        alignment: { type: 'radio', label: 'Alignment', options: ALIGNMENTS },
        ...baseFields(),
    },
    defaultProps: {
        content: '<p>Write something here.</p>',
        alignment: 'left',
        ...baseDefaults(),
    },
    render: ({ id, content, alignment, advanced }) => {
        const rawContent: unknown = content;
        const textClass = `pb-text ${alignClass(alignment)}`;

        return (
            <Block type="Text" id={id} advanced={advanced}>
                {typeof rawContent === 'string' ? (
                    <div
                        className={textClass}
                        dangerouslySetInnerHTML={{ __html: sanitizeHtml(rawContent) }}
                    />
                ) : (
                    <div className={textClass}>{rawContent as ReactNode}</div>
                )}
            </Block>
        );
    },
};

const Image: ComponentConfig<ImageProps> = {
    label: 'Image',
    fields: {
        src: mediaUrlField('Image'),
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
                src: mediaUrlField('Image'),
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

type PageContentProps = BaseProps;

const PageContent: ComponentConfig<PageContentProps> = {
    label: 'Page Content',
    fields: {
        ...baseFields(),
    },
    defaultProps: {
        ...baseDefaults(),
    },
    render: ({ id, advanced }) => (
        <Block type="PageContent" id={id} advanced={advanced}>
            <div className="pb-page-content">
                <div className="pb-loop__placeholder">Page content (theme templates)</div>
            </div>
        </Block>
    ),
};

type LoopProps = BaseProps & {
    source: string;
    columns: string;
    showImage: string;
    showExcerpt: string;
};

const Loop: ComponentConfig<LoopProps> = {
    label: 'Loop',
    fields: {
        source: { type: 'text', label: 'Data source key', placeholder: 'pages' },
        columns: {
            type: 'radio',
            label: 'Columns',
            options: [
                { label: '1', value: '1' },
                { label: '2', value: '2' },
                { label: '3', value: '3' },
            ],
        },
        showImage: {
            type: 'radio',
            label: 'Show image',
            options: [
                { label: 'Yes', value: 'yes' },
                { label: 'No', value: 'no' },
            ],
        },
        showExcerpt: {
            type: 'radio',
            label: 'Show excerpt',
            options: [
                { label: 'Yes', value: 'yes' },
                { label: 'No', value: 'no' },
            ],
        },
        ...baseFields(),
    },
    defaultProps: {
        source: 'pages',
        columns: '3',
        showImage: 'yes',
        showExcerpt: 'yes',
        ...baseDefaults(),
    },
    render: ({ id, source, advanced }) => (
        <Block type="Loop" id={id} advanced={advanced}>
            <div className="pb-loop__placeholder">Loop: {source || 'pages'}</div>
        </Block>
    ),
};

type AccordionItem = { title: string; content: string };
type AccordionProps = BaseProps & { items: AccordionItem[]; openFirst: string };
type TabsItem = { label: string; content: string };
type TabsProps = BaseProps & { items: TabsItem[] };
type TestimonialProps = BaseProps & { quote: string; author: string; role: string; avatar: string };
type PricingFeature = { text: string };
type PricingTableProps = BaseProps & {
    title: string;
    price: string;
    period: string;
    features: PricingFeature[];
    buttonText: string;
    buttonLink: string;
    featured: string;
};
type SliderItem = { image: string; caption: string };
type SliderProps = BaseProps & { items: SliderItem[]; height: number };
type ColumnsProps = BaseProps & { count: string; gap: number; col1: Slot; col2: Slot; col3: Slot; col4: Slot };
type FormField = { label: string; type: string; required: string };
type FormProps = BaseProps & { fields: FormField[]; submitLabel: string; emailTo: string; successMessage: string };

const Accordion: ComponentConfig<AccordionProps> = {
    label: 'Accordion',
    fields: {
        items: {
            type: 'array',
            label: 'Items',
            arrayFields: {
                title: { type: 'text', label: 'Title' },
                content: { type: 'textarea', label: 'Content' },
            },
            defaultItemProps: { title: 'Accordion title', content: 'Accordion content' },
            getItemSummary: (item: AccordionItem) => item?.title || 'Item',
        },
        openFirst: {
            type: 'radio',
            label: 'Open first item',
            options: [
                { label: 'Yes', value: 'yes' },
                { label: 'No', value: 'no' },
            ],
        },
        ...baseFields(),
    },
    defaultProps: {
        items: [{ title: 'Accordion title', content: 'Accordion content' }],
        openFirst: 'yes',
        ...baseDefaults(),
    },
    render: ({ id, items, openFirst, advanced }) => (
        <Block type="Accordion" id={id} advanced={advanced}>
            {Array.isArray(items) && items.length > 0 ? (
                <div className="pb-accordion">
                    {items.map((item, index) => (
                        <details
                            className="pb-accordion__item"
                            key={index}
                            open={openFirst === 'yes' && index === 0}
                        >
                            <summary className="pb-accordion__summary">{item.title || `Item ${index + 1}`}</summary>
                            <div className="pb-accordion__content">{item.content}</div>
                        </details>
                    ))}
                </div>
            ) : (
                <div className="pb-accordion__placeholder">Accordion</div>
            )}
        </Block>
    ),
};

const Tabs: ComponentConfig<TabsProps> = {
    label: 'Tabs',
    fields: {
        items: {
            type: 'array',
            label: 'Tabs',
            arrayFields: {
                label: { type: 'text', label: 'Label' },
                content: { type: 'textarea', label: 'Content' },
            },
            defaultItemProps: { label: 'Tab title', content: 'Tab content' },
            getItemSummary: (item: TabsItem) => item?.label || 'Tab',
        },
        ...baseFields(),
    },
    defaultProps: {
        items: [
            { label: 'Tab 1', content: 'First tab content' },
            { label: 'Tab 2', content: 'Second tab content' },
        ],
        ...baseDefaults(),
    },
    render: ({ id, items, advanced }) => (
        <Block type="Tabs" id={id} advanced={advanced}>
            {Array.isArray(items) && items.length > 0 ? (
                <div className="pb-tabs">
                    {items.map((item, index) => (
                        <div className="pb-tab" key={index}>
                            <input
                                className="pb-sr-only pb-tabs__input"
                                type="radio"
                                name={`${id ?? 'tabs'}-tabs`}
                                id={`${id ?? 'tabs'}-tab-${index}`}
                                defaultChecked={index === 0}
                            />
                            <label className="pb-tabs__label" htmlFor={`${id ?? 'tabs'}-tab-${index}`}>
                                {item.label || `Tab ${index + 1}`}
                            </label>
                            <div className="pb-tabs__panel">{item.content}</div>
                        </div>
                    ))}
                </div>
            ) : (
                <div className="pb-tabs__placeholder">Tabs</div>
            )}
        </Block>
    ),
};

const Testimonial: ComponentConfig<TestimonialProps> = {
    label: 'Testimonial',
    fields: {
        quote: { type: 'textarea', label: 'Quote' },
        author: { type: 'text', label: 'Author' },
        role: { type: 'text', label: 'Role' },
        avatar: mediaUrlField('Avatar'),
        ...baseFields(),
    },
    defaultProps: {
        quote: 'They delivered exactly what we needed.',
        author: 'Happy Customer',
        role: 'Founder',
        avatar: '',
        ...baseDefaults(),
    },
    render: ({ id, quote, author, role, avatar, advanced }) => {
        const avatarUrl = safeMediaUrl(avatar);

        return (
            <Block type="Testimonial" id={id} advanced={advanced}>
                <figure className="pb-testimonial">
                    {avatarUrl ? <img className="pb-testimonial__avatar" src={avatarUrl} alt={author} /> : null}
                    <blockquote className="pb-testimonial__quote">{quote}</blockquote>
                    {(author || role) && (
                        <figcaption className="pb-testimonial__meta">
                            {author ? <strong className="pb-testimonial__author">{author}</strong> : null}
                            {role ? <span className="pb-testimonial__role">{role}</span> : null}
                        </figcaption>
                    )}
                </figure>
            </Block>
        );
    },
};

const PricingTable: ComponentConfig<PricingTableProps> = {
    label: 'Pricing Table',
    fields: {
        title: { type: 'text', label: 'Title' },
        price: { type: 'text', label: 'Price' },
        period: { type: 'text', label: 'Period' },
        features: {
            type: 'array',
            label: 'Features',
            arrayFields: { text: { type: 'text', label: 'Text' } },
            defaultItemProps: { text: 'Feature' },
            getItemSummary: (item: PricingFeature) => item?.text || 'Feature',
        },
        buttonText: { type: 'text', label: 'Button text' },
        buttonLink: { type: 'text', label: 'Button link' },
        featured: {
            type: 'radio',
            label: 'Featured',
            options: [
                { label: 'No', value: 'no' },
                { label: 'Yes', value: 'yes' },
            ],
        },
        ...baseFields(),
    },
    defaultProps: {
        title: 'Starter',
        price: '$19',
        period: 'month',
        features: [{ text: 'Feature one' }, { text: 'Feature two' }],
        buttonText: 'Choose plan',
        buttonLink: '#',
        featured: 'no',
        ...baseDefaults(),
    },
    render: ({ id, title, price, period, features, buttonText, buttonLink, featured, advanced }) => {
        const isFeatured = featured === 'yes';

        return (
            <Block type="PricingTable" id={id} advanced={advanced}>
                <div className={`pb-pricing${isFeatured ? ' pb-pricing--featured' : ''}`}>
                    {title ? <h3 className="pb-pricing__title">{title}</h3> : null}
                    <div className="pb-pricing__price">
                        <span className="pb-pricing__amount">{price}</span>
                        {period ? <span className="pb-pricing__period">/ {period}</span> : null}
                    </div>
                    {Array.isArray(features) && features.length > 0 && (
                        <ul className="pb-pricing__features">
                            {features.map((feature, index) => {
                                const text = (feature?.text ?? '').trim();
                                return text ? <li key={index}>{text}</li> : null;
                            })}
                        </ul>
                    )}
                    <a
                        className={`pb-button pb-button--medium ${isFeatured ? 'pb-button--solid' : 'pb-button--outline'}`}
                        href={safeLink(buttonLink)}
                    >
                        {buttonText || 'Choose plan'}
                    </a>
                </div>
            </Block>
        );
    },
};

const Slider: ComponentConfig<SliderProps> = {
    label: 'Slider',
    fields: {
        items: {
            type: 'array',
            label: 'Slides',
            arrayFields: {
                image: mediaUrlField('Image'),
                caption: { type: 'text', label: 'Caption' },
            },
            defaultItemProps: { image: '', caption: '' },
            getItemSummary: (item: SliderItem) => item?.caption || item?.image || 'Slide',
        },
        height: { type: 'number', label: 'Height (px)', min: 120, max: 800, step: 20 },
        ...baseFields(),
    },
    defaultProps: {
        items: [{ image: '', caption: '' }],
        height: 360,
        ...baseDefaults(),
    },
    render: ({ id, items, height, advanced }) => {
        const slides = (Array.isArray(items) ? items : [])
            .map((item) => ({ image: safeMediaUrl(item?.image ?? ''), caption: item?.caption ?? '' }))
            .filter((item): item is { image: string; caption: string } => item.image !== null);
        const px = Number.isFinite(height) ? Math.min(Math.max(height, 120), 800) : 360;

        return (
            <Block type="Slider" id={id} advanced={advanced}>
                {slides.length > 0 ? (
                    <div className="pb-slider" style={{ ['--pb-slider-height' as string]: `${px}px` }}>
                        <div className="pb-slider__track">
                            {slides.map((slide, index) => (
                                <figure className="pb-slider__slide" key={index}>
                                    <img src={slide.image} alt={slide.caption} loading="lazy" />
                                    {slide.caption ? <figcaption className="pb-slider__caption">{slide.caption}</figcaption> : null}
                                </figure>
                            ))}
                        </div>
                    </div>
                ) : (
                    <div className="pb-slider__placeholder">Slider</div>
                )}
            </Block>
        );
    },
};

const Columns: ComponentConfig<ColumnsProps> = {
    label: 'Columns',
    fields: {
        count: {
            type: 'radio',
            label: 'Columns',
            options: [
                { label: '2 columns', value: '2' },
                { label: '3 columns', value: '3' },
                { label: '4 columns', value: '4' },
            ],
        },
        gap: { type: 'number', label: 'Gap (px)', min: 0, max: 96, step: 4 },
        col1: { type: 'slot', label: 'Column 1' },
        col2: { type: 'slot', label: 'Column 2' },
        col3: { type: 'slot', label: 'Column 3' },
        col4: { type: 'slot', label: 'Column 4' },
        ...baseFields(),
    },
    defaultProps: {
        count: '3',
        gap: 16,
        col1: [],
        col2: [],
        col3: [],
        col4: [],
        ...baseDefaults(),
    },
    render: ({ id, count, gap, col1, col2, col3, col4, advanced }) => {
        const countValue = [2, 3, 4].includes(Number(count)) ? Number(count) : 3;
        const slots = [col1, col2, col3, col4].slice(0, countValue);
        const gapPx = Number.isFinite(gap) ? Math.min(Math.max(gap, 0), 96) : 16;

        return (
            <Block type="Columns" id={id} advanced={advanced}>
                <div
                    className={`pb-columns pb-columns--${countValue}`}
                    style={{ gap: `${gapPx}px`, gridTemplateColumns: `repeat(${countValue}, minmax(0, 1fr))` }}
                >
                    {slots.map((slot, index) => (
                        <div className="pb-columns__col" key={index}>
                            {slot({ style: { display: 'flex', flexDirection: 'column', flex: 1 } })}
                        </div>
                    ))}
                </div>
            </Block>
        );
    },
};

const Form: ComponentConfig<FormProps> = {
    label: 'Form',
    fields: {
        fields: {
            type: 'array',
            label: 'Fields',
            arrayFields: {
                label: { type: 'text', label: 'Label' },
                type: {
                    type: 'radio',
                    label: 'Type',
                    options: [
                        { label: 'Text', value: 'text' },
                        { label: 'Email', value: 'email' },
                        { label: 'Textarea', value: 'textarea' },
                    ],
                },
                required: {
                    type: 'radio',
                    label: 'Required',
                    options: [
                        { label: 'No', value: 'no' },
                        { label: 'Yes', value: 'yes' },
                    ],
                },
            },
            defaultItemProps: { label: 'Field', type: 'text', required: 'no' },
            getItemSummary: (item: FormField) => item?.label || 'Field',
        },
        submitLabel: { type: 'text', label: 'Submit button text' },
        emailTo: { type: 'text', label: 'Send to email (optional)' },
        successMessage: { type: 'text', label: 'Success message' },
        ...baseFields(),
    },
    defaultProps: {
        fields: [
            { label: 'Name', type: 'text', required: 'yes' },
            { label: 'Email', type: 'email', required: 'yes' },
            { label: 'Message', type: 'textarea', required: 'no' },
        ],
        submitLabel: 'Send message',
        emailTo: '',
        successMessage: 'Thank you! Your submission has been received.',
        ...baseDefaults(),
    },
    render: ({ id, fields, submitLabel, advanced }) => {
        const list = Array.isArray(fields) ? fields : [];

        return (
            <Block type="Form" id={id} advanced={advanced}>
                <div className="pb-form">
                    {list.map((field, index) => (
                        <div className="pb-form__field" key={index}>
                            <label>
                                {field.label || `Field ${index + 1}`}
                                {field.required === 'yes' ? ' *' : ''}
                            </label>
                            {field.type === 'textarea' ? (
                                <textarea rows={4} disabled />
                            ) : (
                                <input type={field.type === 'email' ? 'email' : 'text'} disabled />
                            )}
                        </div>
                    ))}
                    <button className="pb-button pb-button--solid pb-button--medium" type="button" disabled>
                        {submitLabel || 'Submit'}
                    </button>
                </div>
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
        Columns,
        Heading,
        Text,
        Image,
        Button,
        Video,
        Divider,
        Icon,
        IconBox,
        Gallery,
        Accordion,
        Tabs,
        Testimonial,
        PricingTable,
        Slider,
        Form,
        PageContent,
        Loop,
        Spacer,
    };

    const categories: Record<string, { title: string; components: string[] }> = {
        content: {
            title: 'Content',
            components: [
                'Heading', 'Text', 'Image', 'Button', 'Video', 'Divider', 'Icon', 'IconBox',
                'Gallery', 'Accordion', 'Tabs', 'Testimonial', 'PricingTable', 'Slider',
            ],
        },
        layout: {
            title: 'Layout',
            components: ['Container', 'Columns', 'Spacer'],
        },
        forms: {
            title: 'Forms',
            components: ['Form'],
        },
        theme: {
            title: 'Theme',
            components: ['PageContent', 'Loop'],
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
