import { useEffect, useState } from 'react';
import type { DesignRecord, EditorApi } from '../api';
import { Modal } from './Modal';

type DesignPanelProps = {
    api: EditorApi;
    onClose: () => void;
    onSaved: (design: DesignRecord) => void;
};

export function DesignPanel({ api, onClose, onSaved }: DesignPanelProps) {
    const [primary, setPrimary] = useState('#1f5fd1');
    const [text, setText] = useState('#1a1a1a');
    const [font, setFont] = useState('system-ui, -apple-system, "Segoe UI", sans-serif');
    const [message, setMessage] = useState('');
    const [error, setError] = useState('');
    const [busy, setBusy] = useState(false);

    useEffect(() => {
        api.getDesign()
            .then((design) => {
                setPrimary(design.colors?.primary ?? '#1f5fd1');
                setText(design.colors?.text ?? '#1a1a1a');
                setFont(design.fonts?.base ?? 'system-ui, -apple-system, "Segoe UI", sans-serif');
            })
            .catch((err: unknown) => setError(err instanceof Error ? err.message : 'Could not load design settings.'));
    }, []);

    const save = () => {
        setBusy(true);
        setError('');
        setMessage('');

        api.saveDesign({ colors: { primary, text }, fonts: { base: font } })
            .then((design) => {
                onSaved(design);
                setMessage('Design settings saved.');
            })
            .catch((err: unknown) => setError(err instanceof Error ? err.message : 'Could not save design settings.'))
            .finally(() => setBusy(false));
    };

    return (
        <Modal
            title="Design system"
            onClose={onClose}
            footer={<button className="pf-toolbar__button pf-toolbar__button--primary" type="button" onClick={save} disabled={busy}>{busy ? 'Saving...' : 'Save design'}</button>}
        >
            <div className="pf-form-row">
                <label htmlFor="pf-design-primary">Primary color</label>
                <input id="pf-design-primary" className="pf-input" type="text" value={primary} onChange={(event) => setPrimary(event.target.value)} placeholder="#1f5fd1" />
            </div>
            <div className="pf-form-row">
                <label htmlFor="pf-design-text">Text color</label>
                <input id="pf-design-text" className="pf-input" type="text" value={text} onChange={(event) => setText(event.target.value)} placeholder="#1a1a1a" />
            </div>
            <div className="pf-form-row">
                <label htmlFor="pf-design-font">Base font family</label>
                <input id="pf-design-font" className="pf-input" type="text" value={font} onChange={(event) => setFont(event.target.value)} placeholder="Inter, sans-serif" />
            </div>
            {message && <p className="pf-form-message" role="status">{message}</p>}
            {error && <p className="pf-error" role="alert">{error}</p>}
        </Modal>
    );
}
