import type { Data } from '@puckeditor/core';
import { useEffect, useState } from 'react';
import type { EditorApi, TemplateRecord } from '../api';
import { Modal } from './Modal';

type TemplatesPanelProps = {
    api: EditorApi;
    currentData: Data;
    onClose: () => void;
    onApply: (data: Data) => void;
};

export function TemplatesPanel({ api, currentData, onClose, onApply }: TemplatesPanelProps) {
    const [templates, setTemplates] = useState<TemplateRecord[]>([]);
    const [name, setName] = useState('');
    const [message, setMessage] = useState('');
    const [error, setError] = useState('');
    const [busy, setBusy] = useState(false);

    useEffect(() => {
        api.templatesList()
            .then(setTemplates)
            .catch((err: unknown) => setError(err instanceof Error ? err.message : 'Could not load templates.'));
    }, []);

    const saveTemplate = () => {
        const trimmed = name.trim();

        if (!trimmed) {
            setError('Enter a template name.');
            return;
        }

        setBusy(true);
        setError('');
        api.createTemplate(trimmed, currentData)
            .then((template) => {
                setTemplates((previous) => [template, ...previous]);
                setName('');
                setMessage(`Saved template "${template.name}".`);
            })
            .catch((err: unknown) => setError(err instanceof Error ? err.message : 'Could not save template.'))
            .finally(() => setBusy(false));
    };

    const remove = (template: TemplateRecord) => {
        if (!window.confirm(`Delete template "${template.name}"?`)) {
            return;
        }

        api.deleteTemplate(template.id)
            .then(() => setTemplates((previous) => previous.filter((item) => item.id !== template.id)))
            .catch((err: unknown) => setError(err instanceof Error ? err.message : 'Could not delete template.'));
    };

    const apply = (template: TemplateRecord) => {
        const data = template.data as Partial<Data>;
        const next: Data = {
            root: data.root ?? { props: {} },
            content: data.content ?? [],
            ...(data.zones ? { zones: data.zones } : {}),
        } as Data;

        onApply(next);
    };

    return (
        <Modal title="Templates" onClose={onClose}>
            <div className="pf-toolbar__group">
                <input
                    className="pf-input"
                    type="text"
                    aria-label="Template name"
                    placeholder="Template name"
                    value={name}
                    onChange={(event) => setName(event.target.value)}
                    style={{ flex: 1 }}
                />
                <button className="pf-button" type="button" onClick={saveTemplate} disabled={busy}>
                    Save current page
                </button>
            </div>
            {message && <p className="pf-form-message" role="status">{message}</p>}
            {error && <p className="pf-error" role="alert">{error}</p>}

            <ul className="pf-list" style={{ marginTop: 12 }}>
                {templates.map((template) => (
                    <li className="pf-list__item" key={template.id}>
                        <div>
                            <div>{template.name}</div>
                            <div className="pf-list__meta">{template.slug}</div>
                        </div>
                        <div className="pf-toolbar__group">
                            <button className="pf-mini-button" type="button" onClick={() => apply(template)}>Apply</button>
                            <button className="pf-mini-button pf-mini-button--danger" type="button" onClick={() => remove(template)}>Delete</button>
                        </div>
                    </li>
                ))}
            </ul>
            {templates.length === 0 && <p className="pf-list__meta" style={{ marginTop: 12 }}>No templates saved yet.</p>}
        </Modal>
    );
}
