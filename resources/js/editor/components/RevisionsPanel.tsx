import { useEffect, useState } from 'react';
import type { EditorApi, PageRecord, RevisionRecord } from '../api';
import { Modal } from './Modal';

type RevisionsPanelProps = {
    api: EditorApi;
    pageId: number | null;
    onClose: () => void;
    onRestored: (page: PageRecord) => void;
};

export function RevisionsPanel({ api, pageId, onClose, onRestored }: RevisionsPanelProps) {
    const [revisions, setRevisions] = useState<RevisionRecord[]>([]);
    const [error, setError] = useState('');
    const [busyId, setBusyId] = useState<number | null>(null);

    useEffect(() => {
        if (pageId === null) {
            return;
        }

        api.revisionsList(pageId)
            .then(setRevisions)
            .catch((err: unknown) => setError(err instanceof Error ? err.message : 'Could not load revisions.'));
    }, [pageId]);

    const restore = (revision: RevisionRecord) => {
        if (pageId === null) {
            return;
        }

        if (!window.confirm('Restore this revision into the draft?')) {
            return;
        }

        setBusyId(revision.id);
        setError('');

        api.revisionRestore(pageId, revision.id)
            .then((page) => onRestored(page))
            .catch((err: unknown) => setError(err instanceof Error ? err.message : 'Could not restore revision.'))
            .finally(() => setBusyId(null));
    };

    return (
        <Modal title="Revisions" onClose={onClose}>
            {pageId === null && <p className="pf-list__meta">Save the page first to see revisions.</p>}
            {error && <p className="pf-error" role="alert">{error}</p>}
            <ul className="pf-list">
                {revisions.map((revision) => (
                    <li className="pf-list__item" key={revision.id}>
                        <div>
                            <div>{revision.label || 'Revision'}</div>
                            <div className="pf-list__meta">
                                {revision.created_at ? new Date(revision.created_at).toLocaleString() : ''}
                            </div>
                        </div>
                        <button
                            className="pf-mini-button"
                            type="button"
                            onClick={() => restore(revision)}
                            disabled={busyId === revision.id}
                        >
                            {busyId === revision.id ? 'Restoring...' : 'Restore'}
                        </button>
                    </li>
                ))}
            </ul>
            {pageId !== null && revisions.length === 0 && (
                <p className="pf-list__meta" style={{ marginTop: 12 }}>No revisions yet.</p>
            )}
        </Modal>
    );
}
