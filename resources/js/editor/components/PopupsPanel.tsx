import { useEffect, useState } from 'react';
import type { EditorApi, PopupRecord } from '../api';
import { ConditionsEditor, type ConditionsValue } from './ConditionsEditor';
import { Modal } from './Modal';

type PopupsPanelProps = {
    api: EditorApi;
    onClose: () => void;
};

type PopupForm = ConditionsValue & {
    name: string;
    trigger_type: string;
    trigger_value: string;
    priority: string;
    active: string;
};

const emptyForm = (): PopupForm => ({
    name: '',
    trigger_type: 'page_load',
    trigger_value: '',
    priority: '10',
    active: 'yes',
    match: 'all',
    rules: [],
});

const triggerLabels: Record<string, string> = {
    page_load: 'On page load',
    delay: 'After delay (ms)',
    scroll: 'On scroll percentage',
    exit_intent: 'Exit intent',
    click: 'On click selector',
};

const triggerHints: Record<string, string> = {
    page_load: '',
    delay: '1500',
    scroll: '50',
    exit_intent: '',
    click: '.open-popup-button',
};

export function PopupsPanel({ api, onClose }: PopupsPanelProps) {
    const [popups, setPopups] = useState<PopupRecord[]>([]);
    const [editing, setEditing] = useState<PopupRecord | null>(null);
    const [form, setForm] = useState<PopupForm>(emptyForm());
    const [message, setMessage] = useState('');
    const [error, setError] = useState('');
    const [busy, setBusy] = useState(false);

    const load = () => {
        api.popupsList()
            .then(setPopups)
            .catch((expiring: unknown) => setError(expiring instanceof Error ? expiring.message : 'Could not load popups.'));
    };

    useEffect(() => {
        load();
    }, []);

    const resetForm = () => {
        setEditing(null);
        setForm(emptyForm());
    };

    const startEdit = (popup: PopupRecord) => {
        setEditing(popup);
        setForm({
            name: popup.name,
            trigger_type: popup.trigger_type,
            trigger_value: popup.trigger_value ?? '',
            priority: String(popup.priority ?? 10),
            active: popup.is_active ? 'yes' : 'no',
            match: popup.conditions?.match ?? 'all',
            rules: Array.isArray(popup.conditions?.rules) ? popup.conditions.rules : [],
        });
        setMessage('');
        setError('');
    };

    const save = () => {
        const name = form.name.trim();

        if (!name) {
            setError('Enter a popup name.');
            return;
        }

        setBusy(true);
        setError('');
        setMessage('');

        const payload = {
            name,
            data: editing?.data ?? { root: { props: {} }, content: [] },
            conditions: { match: form.match, rules: form.rules },
            trigger_type: form.trigger_type,
            trigger_value: form.trigger_value.trim() || null,
            priority: Number(form.priority) || 10,
            is_active: form.active === 'yes',
        };

        const request = editing ? api.updatePopup(editing.id, payload) : api.createPopup(payload);

        request
            .then((saved) => {
                setPopups((previous) => {
                    const exists = previous.some((item) => item.id === saved.id);
                    return exists ? previous.map((item) => (item.id === saved.id ? saved : item)) : [saved, ...previous];
                });
                setMessage(`Saved popup "${saved.name}".`);
                resetForm();
            })
            .catch((expiring: unknown) => setError(expiring instanceof Error ? expiring.message : 'Could not save popup.'))
            .finally(() => setBusy(false));
    };

    const remove = (popup: PopupRecord) => {
        if (!window.confirm(`Delete popup "${popup.name}"?`)) {
            return;
        }

        api.deletePopup(popup.id)
            .then(() => setPopups((previous) => previous.filter((item) => item.id !== popup.id)))
            .catch((expiring: unknown) => setError(expiring instanceof Error ? expiring.message : 'Could not delete popup.'));
    };

    const openLayout = (popup: PopupRecord) => {
        window.location.href = window.location.pathname + '?popup=' + popup.id;
    };

    return (
        <Modal title="Popups" onClose={onClose}>
            <p className="pf-list__meta" style={{ marginTop: 0 }}>
                Popups are active immediately and match pages by the rules below.
            </p>
            <div className="pf-form-row">
                <label htmlFor="pf-popup-name">Name</label>
                <input
                    id="pf-popup-name"
                    className="pf-input"
                    type="text"
                    value={form.name}
                    onChange={(event) => setForm({ ...form, name: event.target.value })}
                    placeholder="Newsletter popup"
                />
            </div>
            <div className="pf-toolbar__group" style={{ marginBottom: 10 }}>
                <select
                    className="pf-input"
                    aria-label="Trigger"
                    value={form.trigger_type}
                    onChange={(event) => setForm({ ...form, trigger_type: event.target.value })}
                >
                    {Object.entries(triggerLabels).map(([value, label]) => (
                        <option key={value} value={value}>{label}</option>
                    ))}
                </select>
                {triggerHints[form.trigger_type] !== '' && (
                    <input
                        className="pf-input"
                        type="text"
                        aria-label="Trigger value"
                        placeholder={triggerHints[form.trigger_type]}
                        value={form.trigger_value}
                        onChange={(event) => setForm({ ...form, trigger_value: event.target.value })}
                        style={{ flex: 1 }}
                    />
                )}
            </div>
            <ConditionsEditor value={{ match: form.match, rules: form.rules }} onChange={(next) => setForm({ ...form, ...next })} />
            <div className="pf-toolbar__group" style={{ marginTop: 8 }}>
                <label className="pf-list__meta" htmlFor="pf-popup-priority">Priority</label>
                <input
                    id="pf-popup-priority"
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
                    {editing ? 'Update popup' : 'Create popup'}
                </button>
                {editing && (
                    <button className="pf-toolbar__button" type="button" onClick={resetForm}>
                        Cancel edit
                    </button>
                )}
            </div>
            {message && <p className="pf-form-message" role="status">{message}</p>}
            {error && <p className="pf-error" role="alert">{error}</p>}

            <h3 className="pf-modal__title" style={{ marginTop: 16, marginBottom: 8, fontSize: 14 }}>Saved popups</h3>
            <ul className="pf-list">
                {popups.map((popup) => (
                    <li className="pf-list__item" key={popup.id}>
                        <div>
                            <div>{popup.name}</div>
                            <div className="pf-list__meta">
                                {triggerLabels[popup.trigger_type] ?? popup.trigger_type} · Priority {popup.priority} · {popup.is_active ? 'Active' : 'Inactive'}
                            </div>
                        </div>
                        <div className="pf-toolbar__group">
                            <button className="pf-mini-button" type="button" onClick={() => openLayout(popup)}>Edit layout</button>
                            <button className="pf-mini-button" type="button" onClick={() => startEdit(popup)}>Settings</button>
                            <button className="pf-mini-button pf-mini-button--danger" type="button" onClick={() => remove(popup)}>Delete</button>
                        </div>
                    </li>
                ))}
            </ul>
            {popups.length === 0 && <p className="pf-list__meta">No popups yet.</p>}
        </Modal>
    );
}
