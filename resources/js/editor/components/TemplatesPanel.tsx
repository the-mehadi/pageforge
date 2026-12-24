import type { Data } from '@puckeditor/core';
import { useEffect, useRef, useState } from 'react';
import type { EditorApi, StarterTemplate, TemplateRecord } from '../api';
import { Modal } from './Modal';

type TemplatesPanelProps = {
    api: EditorApi;
    currentData: Data;
    onClose: () => void;
    onApply: (data: Data) => void;
};

function normalizeData(raw: Partial<Data> | Record<string, unknown>): Data {
    const record = raw as Partial<Data>;

    if (!Array.isArray(record?.content)) {
        throw new Error('Invalid template JSON: missing content array.');
    }

    return {
        root: record.root ?? { props: {} },
        content: record.content,
        ...(record.zones ? { zones: record.zones } : {}),
    } as Data;
}

export function TemplatesPanel({ api, currentData, onClose, onApply }: TemplatesPanelProps) {
    const [templates, setTemplates] = useState<TemplateRecord[]>([]);
    const [starters, setStarters] = useState<StarterTemplate[]>([]);
    const [name, setName] = useState('');
    const [message, setMessage] = useState('');
    const [error, setError] = useState('');
    const [busy, setBusy] = useState(false);
    const importInput = useRef<HTMLInputElement | null>(null);

    useEffect(() => {
        api.templatesList()
            .then(setTemplates)
            .catch((err: unknown) => setError(err instanceof Error ? err.message : 'Could not load templates.'));

        api.starterTemplatesList()
            .then(setStarters)
            .catch(() => setStarters([]));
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

    const applyTemplate = (template: TemplateRecord | StarterTemplate) => {
        try {
            onApply(normalizeData(template.data));
        } catch (err: unknown) {
            setError(err instanceof Error ? err.message : 'Could not apply template.');
        }
    };

    const exportJson = () => {
        const blob = new Blob([JSON.stringify(currentData, null, 2)], { type: 'application/json' });
        const url = URL.createObjectURL(blob);
        const link = document.createElement('a');
        link.href = url;
        link.download = 'pageforge-page.json';
        document.body.appendChild(link);
        link.click();
        link.remove();
        URL.revokeObjectURL(url);
        setMessage('Exported page JSON.');
    };

    const importJson = (file: File) => {
        file.text()
            .then((text) => {
                const parsed = JSON.parse(text);
                const raw = parsed && typeof parsed === 'object' && parsed.data && typeof parsed.data === 'object'
                    ? parsed.data
                    : parsed;
                onApply(normalizeData(raw));
            })
            .catch((err: unknown) => setError(err instanceof Error ? err.message : 'Could not import JSON.'));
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

            <div className="pf-toolbar__group" style={{ marginTop: 8 }}>
                <button className="pf-button" type="button" onClick={exportJson}>Export JSON</button>
                <button className="pf-button" type="button" onClick={() => importInput.current?.click()}>Import JSON</button>
                <input
                    ref={importInput}
                    type="file"
                    accept="application/json,.json"
                    style={{ display: 'none' }}
                    onChange={(event) => {
                        const file = event.target.files?.[0];

                        if (file) {
                            importJson(file);
                        }

                        event.target.value = '';
                    }}
                />
            </div>

            {message && <p className="pf-form-message" role="status">{message}</p>}
            {error && <p className="pf-error" role="alert">{error}</p>}

            <h3 className="pf-modal__title" style={{ marginTop: 16, marginBottom: 8, fontSize: 14 }}>Saved templates</h3>
            <ul className="pf-list">
                {templates.map((template) => (
                    <li className="pf-list__item" key={template.id}>
                        <div>
                            <div>{template.name}</div>
                            <div className="pf-list__meta">{template.slug}</div>
                        </div>
                        <div className="pf-toolbar__group">
                            <button className="pf-mini-button" type="button" onClick={() => applyTemplate(template)}>Apply</button>
                            <button className="pf-mini-button pf-mini-button--danger" type="button" onClick={() => remove(template)}>Delete</button>
                        </div>
                    </li>
                ))}
            </ul>
            {templates.length === 0 && <p className="pf-list__meta">No templates saved yet.</p>}

            <h3 className="pf-modal__title" style={{ marginTop: 16, marginBottom: 8, fontSize: 14 }}>Starter templates</h3>
            <ul className="pf-list">
                {starters.map((starter) => (
                    <li className="pf-list__item" key={starter.id}>
                        <div>
                            <div>{starter.name}</div>
                            <div className="pf-list__meta">{starter.slug}</div>
                        </div>
                        <button className="pf-mini-button" type="button" onClick={() => applyTemplate(starter)}>Apply</button>
                    </li>
                ))}
            </ul>
            {starters.length === 0 && <p className="pf-list__meta">No starter templates available.</p>}
        </Modal>
    );
}
