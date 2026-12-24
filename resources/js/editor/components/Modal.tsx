import type { ReactNode } from 'react';

type ModalProps = {
    title: string;
    onClose: () => void;
    children: ReactNode;
    footer?: ReactNode;
};

export function Modal({ title, onClose, children, footer }: ModalProps) {
    return (
        <div className="pf-modal-backdrop" role="presentation" onMouseDown={(event) => {
            if (event.target === event.currentTarget) {
                onClose();
            }
        }}>
            <div className="pf-modal" role="dialog" aria-modal="true" aria-label={title}>
                <div className="pf-modal__header">
                    <h2 className="pf-modal__title">{title}</h2>
                    <button className="pf-button" type="button" onClick={onClose}>
                        Close
                    </button>
                </div>
                <div className="pf-modal__body">{children}</div>
                {footer && <div className="pf-modal__footer">{footer}</div>}
            </div>
        </div>
    );
}
