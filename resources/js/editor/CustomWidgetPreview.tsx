import { useEffect, useRef, useState } from 'react';

type CustomWidgetPreviewProps = {
    type: string;
    props: Record<string, unknown>;
    requestPreview?: (type: string, props: Record<string, unknown>) => Promise<string>;
    fallbackLabel: string;
};

export function CustomWidgetPreview({ type, props, requestPreview, fallbackLabel }: CustomWidgetPreviewProps) {
    const [html, setHtml] = useState('');
    const [error, setError] = useState(false);
    const sequence = useRef(0);

    useEffect(() => {
        if (!requestPreview) {
            return;
        }

        const current = ++sequence.current;

        const timer = window.setTimeout(() => {
            requestPreview(type, props)
                .then((result) => {
                    if (sequence.current === current) {
                        setHtml(result);
                        setError(false);
                    }
                })
                .catch(() => {
                    if (sequence.current === current) {
                        setError(true);
                    }
                });
        }, 250);

        return () => window.clearTimeout(timer);
    }, [type, requestPreview, JSON.stringify(props)]);

    if (error) {
        return <div className="pb-custom-widget-error">Preview failed for {fallbackLabel}</div>;
    }

    if (!html) {
        return <div className="pb-custom-widget-placeholder">{fallbackLabel}</div>;
    }

    return <div className="pf-custom-widget-preview" dangerouslySetInnerHTML={{ __html: html }} />;
}
