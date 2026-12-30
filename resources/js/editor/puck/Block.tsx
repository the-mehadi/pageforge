import type { ReactNode } from 'react';
import { blockCssClass, blockElementId, type AdvancedValue } from './style';

type BlockProps = {
    type: string;
    id?: string;
    advanced?: AdvancedValue;
    children: ReactNode;
};

export function Block({ type, id, advanced, children }: BlockProps) {
    const elementId = blockElementId(id, advanced, type);
    const customClass = blockCssClass(advanced);
    const classes = ['pb-block', `pb-block--${type}`, customClass].filter(Boolean).join(' ');

    return (
        <div id={elementId} className={classes} data-pb-type={type}>
            <span className="pb-sr-only">{type}</span>
            {children}
        </div>
    );
}
