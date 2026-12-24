import { useEffect, useState } from 'react';
import type { EditorApi, ThemeTemplateRecord } from '../api';
import { ConditionsEditor, type ConditionsValue } from './ConditionsEditor';
import { Modal } from './Modal';

type ThemePanelProps = {
    api: EditorApi;
    onClose: () => void;
};

type ThemeForm = ConditionsValue & {
    name: string;
    type: string;
    priority: string;
    active: string;
};

const emptyForm = (): ThemeForm => ({
    name: '',
    type: 'header',
    priority: '10',
    active: 'yes',
    match: 'all',
    rules: [],
});

const themeTypeLabels: Record<string, string> = {
    header: 'Header',
    footer: 'Footer',
    single: 'Single page',
    archive: 'Archive',
    not_found: '404 page',
};

export function ThemeBuilderPanel({ api, onClose }: ThemePanelProps) {
    const [templates, setTemplates] = useState<ThemeTemplateRecord[]>([]);
    const [editing, setEditing] = useState<ThemeTemplateRecord | null>(null);
    const [form, setForm] = useState<ThemeForm>(emptyForm());
    const [message, setMessage] = useState('');
    const [error, setError] = useState('');
    const [busy, setBusy] = useState(false);

    const load = () => {
        api.themeTemplatesList()
            .then(setTemplates)
            .catch((expiring: unknown) => setError(expiring instanceof Error ? expiring.message : 'Could not load theme templates.'));
    };

    useEffect(() => {
        load();
    }, []);

    const resetForm = () => {
        setEditing(null);
        setForm(emptyForm());
    };

    const startEdit = (template: ThemeTemplateRecord) => {
        setEditing(template);
        setForm({
            name: template.name,
            type: template.type,
            priority: String(template.priority ?? 10),
            active: template.is_active ? 'yes' : 'no',
            match: template.conditions?.match ?? 'all',
            rules: Array.isArray(template.conditions?.rules) ? template.conditions.rules : [],
        });
        setMessage('');
        setError('');
    };

    const save = () => {
        const name = form.name.trim();

        if (!name) {
            setError('Enter a template name.');
            return;
        }

        setBusy(true);
        setError('');
        setMessage('');

        const payload = {
            name,
            type: form.type,
            conditions: { match: form.match, rules: form.rules },
            priority: Number(form.priority) || 10,
            is_active: form.active === 'yes',
            data: editing?.data ?? { root: { props: {} }, content: [] },
        };

        const request = editing
            ? api.updateThemeTemplate(editing.id, payload)
            : api.createThemeTemplate(payload);

        request
            .then((saved) => {
                setTemplates((previous) => {
                    const exists = previous.some((item) => item.id === saved.id);
                    return exists ? previous.map((item) => (item.id === saved.id ? saved : item)) : [saved, ...previous];
                });
                setMessage(`Saved theme template "${saved.name}".`);
                resetForm();
            })
            .catch((expiring: unknown) => setError(expiring instanceof Error ? expiring.message : 'Could not save theme template.'))
            .finally(() => setBusy(false));
    };

    const remove = (template: ThemeTemplateRecord) => {
        if (!window.confirm(`Delete theme template "${template.name}"?`)) {
            return;
        }

        api.deleteThemeTemplate(template.id)
            .then(() => setTemplates((previous) => previous.filter((item) => item.id !== template.id)))
            .catch((expiring: unknown) => setError(expiring instanceof Error ? expiring.message : 'Could not delete theme template.'));
    };

    const openLayout = (template: ThemeTemplateRecord) => {
        window.location.href = window.location.pathname + '?theme=' + template.id;
    };

    return (
        <Modal title="Theme builder" onClose={onClose}>
            <p className="pf-list__meta" style={{ marginTop: 0 }}>
                Templates are active immediately. Higher priority wins when multiple conditions match.
            </p>
            <div className="pf-form-row">
                <label htmlFor="pf-theme-name">Name</label>
                <input
                    id="pf-theme-name"
                    className="pf-input"
                    type="text"
                    value={form.name}
                    onChange={(event) => setForm({ ...form, name: event.target.value })}
                    placeholder="Main header"
                />
            </div>
            <div className="pf-form-row">
                <label htmlFor="pf-theme-type">Type</label>
                <select
                    id="pf-theme-type"
                    className="pf-input"
                    value={form.type}
                    onChange={(event) => setForm({ ...form, type: event.target.value })}
                >
                    {Object.entries(themeTypeLabels).map(([value, label]) => (
                        <option key={value} value={value}>{label}</option>
                    ))}
                </select>
            </div>
            <ConditionsEditor value={{ match: form.match, rules: form.rules }} onChange={(next) => setForm({ ...form, ...next })} />
            <div className="pf-toolbar__group" style={{ marginTop: 8 }}>
                <label className="pf-list__meta" htmlFor="pf-theme-priority">Priority</label>
                <input
                    id="pf-theme-priority"
                    className="pf-input"
                    type="number"
                    min={0}
                    max={1000}
                    value={form.priority}
                    onChange={(event) => setForm({ ...form, priority: event.target.value })}
                    style={{ width: 90 }}
                />
                <select
                    className="pf-input"
                    aria-label="Active"
                    value={form.active}
                    onChange={(event) => setForm({ ...form, active: event.target.value })}
                >
                    <option value="yes">Active</option>
                    <option value="no">Inactive</option>
                </select>
            </div>
            <div className="pf-toolbar__group" style={{ marginTop: 10 }}>
                <button className="pf-toolbar__button pf-toolbar__button--primary" type="button" onClick={save} disabled={busy}>
                    {editing ? 'Update template' : 'Create template'}
                </button>
                {editing && (
                    <button className="pf-toolbar__button" type="button" onClick={resetForm}>
                        Cancel edit
                    </button>
                )}
            </div>
            {message && <p className="pf-form-message" role="status">{message}</p>}
            {error && <p className="pf-error" role="alert">{error}</p>}

            <h3 className="pf-modal__title" style={{ marginTop: 16, marginBottom: 8, fontSize: 14 }}>Templates</h3>
            <ul className="pf-list">
                {templates.map((template) => (
                    <li className="pf-list__item" key={template.id}>
                        <div>
                            <div>{template.name} <span className="pf-list__meta">({themeTypeLabels[template.type] ?? template.type})</span></div>
                            <div className="pf-list__meta">
                                Priority {template.priority} · {template.is_active ? 'Active' : 'Inactive'}
                            </div>
                        </div>
                        <div className="pf-toolbar__group">
                            <button className="pf-mini-button" type="button" onClick={() => openLayout(template)}>Edit layout</button>
                            <button className="pf-mini-button" type="button" onClick={() => startEdit(template)}>Settings</button>
                            <button className="pf-mini-button pf-mini-button--danger" type="button" onClick={() => remove(template)}>Delete</button>
                        </div>
                    </li>
                ))}
            </ul>
            {templates.length === 0 && <p className="pf-list__meta">No theme templates yet.</p>}
        </Modal>
    );
}
