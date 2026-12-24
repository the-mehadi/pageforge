import { useEffect, useRef, useState } from 'react';
import type { EditorApi, MediaRecord } from '../api';
import { Modal } from './Modal';

type MediaPanelProps = {
    api: EditorApi;
    onClose: () => void;
    title?: string;
    onSelect?: (media: MediaRecord) => void;
};

export function MediaPanel({ api, onClose, title = 'Media library', onSelect }: MediaPanelProps) {
    const [items, setItems] = useState<MediaRecord[]>([]);
    const [query, setQuery] = useState('');
    const [alt, setAlt] = useState('');
    const [altDrafts, setAltDrafts] = useState<Record<number, string>>({});
    const [message, setMessage] = useState('');
    const [error, setError] = useState('');
    const [busy, setBusy] = useState(false);
    const fileInput = useRef<HTMLInputElement | null>(null);

    const load = (search = query) => {
        setError('');
        api.mediaList(search)
            .then((rows) => {
                setItems(rows);
                setAltDrafts(Object.fromEntries(rows.map((row) => [row.id, row.alt ?? ''])));
            })
            .catch((err: unknown) => setError(err instanceof Error ? err.message : 'Could not load media.'));
    };

    useEffect(() => {
        load('');
    }, []);

    const upload = () => {
        const file = fileInput.current?.files?.[0];

        if (!file) {
            setError('Choose a file first.');
            return;
        }

        setBusy(true);
        setError('');
        setMessage('');

        api.uploadMedia(file, alt)
            .then((media) => {
                setItems((previous) => [media, ...previous]);
                setAltDrafts((previous) => ({ ...previous, [media.id]: media.alt ?? '' }));
                setAlt('');
                if (fileInput.current) {
                    fileInput.current.value = '';
                }
                setMessage(`Uploaded ${media.filename}`);
            })
            .catch((err: unknown) => setError(err instanceof Error ? err.message : 'Upload failed.'))
            .finally(() => setBusy(false));
    };

    const saveAlt = (media: MediaRecord) => {
        api.updateMediaAlt(media.id, altDrafts[media.id] ?? '')
            .then((updated) => {
                setItems((previous) => previous.map((item) => (item.id === updated.id ? updated : item)));
                setMessage('Alt text saved.');
            })
            .catch((err: unknown) => setError(err instanceof Error ? err.message : 'Could not save alt text.'));
    };

    const remove = (media: MediaRecord) => {
        if (!window.confirm(`Delete ${media.filename}?`)) {
            return;
        }

        api.deleteMedia(media.id)
            .then(() => setItems((previous) => previous.filter((item) => item.id !== media.id)))
            .catch((err: unknown) => setError(err instanceof Error ? err.message : 'Delete failed.'));
    };

    const copyUrl = (media: MediaRecord) => {
        navigator.clipboard?.writeText(media.url)
            .then(() => setMessage(`Copied ${media.url}`))
            .catch(() => setMessage(media.url));
    };

    return (
        <Modal title={title} onClose={onClose}>
            <div className="pf-form-row">
                <label htmlFor="pf-media-alt">Alt text for next upload</label>
                <input
                    id="pf-media-alt"
                    className="pf-input"
                    type="text"
                    value={alt}
                    onChange={(event) => setAlt(event.target.value)}
                    placeholder="Describe the image"
                />
            </div>
            <div className="pf-toolbar__group">
                <input ref={fileInput} type="file" aria-label="Choose file" />
                <button className="pf-button" type="button" onClick={upload} disabled={busy}>
                    {busy ? 'Uploading...' : 'Upload'}
                </button>
            </div>

            <form
                className="pf-toolbar__group"
                style={{ marginTop: 12 }}
                onSubmit={(event) => {
                    event.preventDefault();
                    load();
                }}
            >
                <input
                    className="pf-input"
                    type="search"
                    aria-label="Search media"
                    placeholder="Search filename or alt text"
                    value={query}
                    onChange={(event) => setQuery(event.target.value)}
                />
                <button className="pf-button" type="submit">Search</button>
            </form>

            {message && <p className="pf-form-message" role="status">{message}</p>}
            {error && <p className="pf-error" role="alert">{error}</p>}

            <div className="pf-media-grid">
                {items.map((media) => (
                    <div className="pf-media-card" key={media.id}>
                        {media.mime_type.startsWith('image/') ? (
                            <img className="pf-media-card__preview" src={media.url} alt={media.alt ?? ''} />
                        ) : (
                            <div className="pf-media-card__preview" style={{ display: 'flex', alignItems: 'center', justifyContent: 'center', fontSize: 12 }}>
                                {media.mime_type}
                            </div>
                        )}
                        <div className="pf-media-card__body">
                            <span className="pf-media-card__name" title={media.filename}>{media.filename}</span>
                            <input
                                className="pf-input"
                                style={{ height: 28, fontSize: 12 }}
                                type="text"
                                aria-label={`Alt text for ${media.filename}`}
                                value={altDrafts[media.id] ?? ''}
                                onChange={(event) => setAltDrafts((previous) => ({ ...previous, [media.id]: event.target.value }))}
                                placeholder="Alt text"
                            />
                            <div className="pf-media-card__actions">
                                {onSelect && (
                                    <button className="pf-mini-button" type="button" onClick={() => onSelect(media)}>Select</button>
                                )}
                                <button className="pf-mini-button" type="button" onClick={() => copyUrl(media)}>Copy URL</button>
                                <button className="pf-mini-button" type="button" onClick={() => saveAlt(media)}>Save alt</button>
                                <button className="pf-mini-button pf-mini-button--danger" type="button" onClick={() => remove(media)}>Delete</button>
                            </div>
                        </div>
                    </div>
                ))}
            </div>
            {items.length === 0 && <p className="pf-list__meta" style={{ marginTop: 12 }}>No media uploaded yet.</p>}
        </Modal>
    );
}
