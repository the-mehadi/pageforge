import type { Data } from '@puckeditor/core';
import { Puck } from '@puckeditor/core';
import { useCallback, useEffect, useMemo, useRef, useState } from 'react';
import {
    createApi,
    type DesignRecord,
    type EditorApi,
    type MediaRecord,
    type PageRecord,
    type PopupRecord,
    type ThemeTemplateRecord,
    type WidgetDefinition,
} from './api';
import { DesignPanel } from './components/DesignPanel';
import { MediaPanel } from './components/MediaPanel';
import { MediaPickerContext, type MediaPickerApi, type PickedMedia } from './components/MediaPickerContext';
import { Modal } from './components/Modal';
import { PopupsPanel } from './components/PopupsPanel';
import { RevisionsPanel } from './components/RevisionsPanel';
import { SeoPanel } from './components/SeoPanel';
import { TemplatesPanel } from './components/TemplatesPanel';
import { ThemeBuilderPanel } from './components/ThemeBuilderPanel';
import { createPuckConfig } from './puck/config';
import { buildPageCss } from './puck/style';

type EditorProps = {
    apiBase: string;
    pageId: number | null;
    mode: 'page' | 'theme' | 'popup';
    itemId: number | null;
    csrfToken: string;
};

type ActiveModal = 'media' | 'design' | 'templates' | 'revisions' | 'seo' | 'theme' | 'popups' | null;

const emptyData = (): Data => ({ root: { props: {} }, content: [] });

function toEditorData(puck: PageRecord['puck']): Data {
    if (!puck) {
        return emptyData();
    }

    return {
        root: puck.root ?? { props: {} },
        content: puck.content ?? [],
        ...(puck.zones ? { zones: puck.zones } : {}),
    } as Data;
}

function statusLabel(page: PageRecord): string {
    if (page.status === 'published' && page.published_at && new Date(page.published_at).getTime() > Date.now()) {
        return 'scheduled';
    }

    return page.status;
}

export function Editor({ apiBase, pageId, mode = 'page', itemId, csrfToken }: EditorProps) {
    const api: EditorApi = useMemo(() => createApi(apiBase, csrfToken), [apiBase, csrfToken]);
    const [pages, setPages] = useState<PageRecord[]>([]);
    const [currentId, setCurrentId] = useState<number | null>(null);
    const [title, setTitle] = useState('');
    const [meta, setMeta] = useState<Record<string, unknown>>({});
    const [data, setData] = useState<Data | null>(null);
    const [latestData, setLatestData] = useState<Data | null>(null);
    const [updatedAt, setUpdatedAt] = useState<string | null>(null);
    const [editorKey, setEditorKey] = useState(0);
    const [loading, setLoading] = useState(true);
    const [saving, setSaving] = useState(false);
    const [actionBusy, setActionBusy] = useState(false);
    const [notice, setNotice] = useState('');
    const [error, setError] = useState('');
    const [dirty, setDirty] = useState(false);
    const [autoSavePaused, setAutoSavePaused] = useState(false);
    const [activeModal, setActiveModal] = useState<ActiveModal>(null);
    const [pickerOpen, setPickerOpen] = useState(false);
    const pickerResolver = useRef<((value: PickedMedia) => void) | null>(null);
    const [publishOpen, setPublishOpen] = useState(false);
    const [scheduleAt, setScheduleAt] = useState('');
    const [customWidgets, setCustomWidgets] = useState<WidgetDefinition[]>([]);
    const [design, setDesign] = useState<DesignRecord | undefined>(undefined);
    const [themeItem, setThemeItem] = useState<ThemeTemplateRecord | null>(null);
    const [popupItem, setPopupItem] = useState<PopupRecord | null>(null);
    const lastSavedJson = useRef('');

    const syncUrl = (id: number | null) => {
        const url = new URL(window.location.href);

        if (id === null) {
            url.searchParams.delete('page');
        } else {
            url.searchParams.set('page', String(id));
        }

        window.history.replaceState({}, '', url);
    };

    const upsertPage = (saved: PageRecord) => {
        setPages((previous) => {
            const exists = previous.some((page) => page.id === saved.id);

            return exists
                ? previous.map((page) => (page.id === saved.id ? saved : page))
                : [saved, ...previous];
        });
    };

    const loadPage = (page: PageRecord) => {
        const next = toEditorData(page.puck);

        lastSavedJson.current = JSON.stringify(next);
        setCurrentId(page.id);
        setTitle(page.title);
        setMeta(page.meta ?? {});
        setData(next);
        setLatestData(next);
        setUpdatedAt(page.updated_at);
        setEditorKey((key) => key + 1);
        setNotice('');
        setError('');
        setDirty(false);
        setAutoSavePaused(false);
        syncUrl(page.id);
    };

    const startNew = () => {
        const next = emptyData();

        lastSavedJson.current = JSON.stringify(next);
        setCurrentId(null);
        setTitle('');
        setMeta({});
        setData(next);
        setLatestData(next);
        setUpdatedAt(null);
        setEditorKey((key) => key + 1);
        setNotice('');
        setError('');
        setDirty(false);
        setAutoSavePaused(false);
        syncUrl(null);
    };

    const loadLayoutItem = (name: string, rawData: Partial<Data> | Record<string, unknown> | null) => {
        const next = toEditorData((rawData ?? null) as PageRecord['puck']);

        lastSavedJson.current = JSON.stringify(next);
        setCurrentId(null);
        setTitle(name);
        setMeta({});
        setData(next);
        setLatestData(next);
        setUpdatedAt(null);
        setEditorKey((key) => key + 1);
        setNotice('');
        setError('');
        setDirty(false);
        setAutoSavePaused(false);
    };

    useEffect(() => {
        let cancelled = false;
        const widgetsPromise = api.widgetsList().catch(() => [] as WidgetDefinition[]);
        const designPromise = api.getDesign().catch(() => null);

        if (mode === 'theme') {
            Promise.all([widgetsPromise, designPromise, api.themeTemplateShow(itemId ?? 0)])
                .then(([widgetDefinitions, designSettings, item]) => {
                    if (cancelled) {
                        return;
                    }

                    setCustomWidgets(widgetDefinitions);

                    if (designSettings) {
                        setDesign(designSettings);
                    }

                    setThemeItem(item);
                    loadLayoutItem(item.name, item.data);
                    setLoading(false);
                })
                .catch((err: unknown) => {
                    if (!cancelled) {
                        setError(err instanceof Error ? err.message : 'Could not load theme template.');
                        setLoading(false);
                    }
                });

            return () => {
                cancelled = true;
            };
        }

        if (mode === 'popup') {
            Promise.all([widgetsPromise, designPromise, api.popupShow(itemId ?? 0)])
                .then(([widgetDefinitions, designSettings, item]) => {
                    if (cancelled) {
                        return;
                    }

                    setCustomWidgets(widgetDefinitions);

                    if (designSettings) {
                        setDesign(designSettings);
                    }

                    setPopupItem(item);
                    loadLayoutItem(item.name, item.data);
                    setLoading(false);
                })
                .catch((err: unknown) => {
                    if (!cancelled) {
                        setError(err instanceof Error ? err.message : 'Could not load popup.');
                        setLoading(false);
                    }
                });

            return () => {
                cancelled = true;
            };
        }

        Promise.all([api.list(), widgetsPromise, designPromise])
            .then(([rows, widgetDefinitions, designSettings]) => {
                if (cancelled) {
                    return;
                }

                setPages(rows);
                setCustomWidgets(widgetDefinitions);

                if (designSettings) {
                    setDesign(designSettings);
                }

                const initial = rows.find((page) => page.id === pageId) ?? rows[0];

                if (initial) {
                    loadPage(initial);
                } else {
                    startNew();
                }

                setLoading(false);
            })
            .catch((err: unknown) => {
                if (!cancelled) {
                    setError(err instanceof Error ? err.message : 'Could not load pages.');
                    setLoading(false);
                }
            });

        return () => {
            cancelled = true;
        };
    }, []);

    const save = async (puckData: Data, quiet = false): Promise<PageRecord | boolean | null> => {
        if (saving) {
            return null;
        }

        const saveTitle = title.trim() || 'Untitled page';

        if (!title.trim()) {
            setTitle(saveTitle);
        }

        setSaving(true);

        if (!quiet) {
            setError('');
            setNotice('Saving...');
        }

        try {
            if (mode === 'theme' || mode === 'popup') {
                const layoutName = title.trim() || (mode === 'theme' ? 'Untitled template' : 'Untitled popup');

                if (!title.trim()) {
                    setTitle(layoutName);
                }

                if (mode === 'theme') {
                    if (!themeItem) {
                        return null;
                    }

                    const saved = await api.updateThemeTemplate(themeItem.id, {
                        name: layoutName,
                        type: themeItem.type,
                        conditions: themeItem.conditions,
                        priority: themeItem.priority,
                        is_active: themeItem.is_active,
                        data: puckData,
                    });
                    setThemeItem(saved);
                } else {
                    if (!popupItem) {
                        return null;
                    }

                    const saved = await api.updatePopup(popupItem.id, {
                        name: layoutName,
                        conditions: popupItem.conditions,
                        trigger_type: popupItem.trigger_type,
                        trigger_value: popupItem.trigger_value,
                        priority: popupItem.priority,
                        is_active: popupItem.is_active,
                        data: puckData,
                    });
                    setPopupItem(saved);
                }

                lastSavedJson.current = JSON.stringify(puckData);
                setDirty(false);
                setAutoSavePaused(false);

                if (!quiet) {
                    setNotice(mode === 'theme' ? 'Template saved' : 'Popup saved');
                }

                return true;
            }

            const payload = {
                title: saveTitle,
                data: puckData,
                meta,
                ...(currentId !== null && updatedAt ? { expected_updated_at: updatedAt } : {}),
            };
            const saved = currentId === null
                ? await api.create(payload)
                : await api.update(currentId, payload);

            upsertPage(saved);
            lastSavedJson.current = JSON.stringify(puckData);
            setMeta(saved.meta ?? meta);
            setUpdatedAt(saved.updated_at);
            setDirty(false);
            setAutoSavePaused(false);

            if (currentId === null) {
                setCurrentId(saved.id);
                syncUrl(saved.id);
            }

            if (!quiet) {
                setNotice('Draft saved');
            }

            return saved;
        } catch (err: unknown) {
            setNotice('');

            if (err instanceof Error && 'status' in err && (err as { status?: number }).status === 409) {
                setAutoSavePaused(true);
            }

            setError(err instanceof Error ? err.message : 'Could not save.');
            return null;
        } finally {
            setSaving(false);
        }
    };

    const publish = async (scheduled: string | null) => {
        if (actionBusy || saving) {
            return;
        }

        setActionBusy(true);
        setError('');

        try {
            const saved = await save(latestData ?? data ?? emptyData(), true);

            if (!saved || typeof saved !== 'object') {
                return;
            }

            const published = await api.publish(saved.id, scheduled);

            upsertPage(published);
            setUpdatedAt(published.updated_at);
            setDirty(false);
            setPublishOpen(false);
            setScheduleAt('');
            setNotice(scheduled ? 'Page scheduled' : 'Page published');
        } catch (err: unknown) {
            setError(err instanceof Error ? err.message : 'Could not publish page.');
        } finally {
            setActionBusy(false);
        }
    };

    const unpublish = async () => {
        if (currentId === null || actionBusy || saving) {
            return;
        }

        setActionBusy(true);
        setError('');

        try {
            const page = await api.unpublish(currentId);

            upsertPage(page);
            setUpdatedAt(page.updated_at);
            setNotice('Page unpublished');
        } catch (err: unknown) {
            setError(err instanceof Error ? err.message : 'Could not unpublish page.');
        } finally {
            setActionBusy(false);
        }
    };

    const handlePuckChange = (next: Data) => {
        const serialized = JSON.stringify(next);

        if (serialized === lastSavedJson.current) {
            return;
        }

        setLatestData(next);
        setDirty(true);
    };

    useEffect(() => {
        if (!dirty) {
            return;
        }

        const handler = (event: BeforeUnloadEvent) => {
            event.preventDefault();
            event.returnValue = '';
        };

        window.addEventListener('beforeunload', handler);

        return () => window.removeEventListener('beforeunload', handler);
    }, [dirty]);

    useEffect(() => {
        const canAutoSave = mode === 'page'
            ? currentId !== null
            : mode === 'theme'
                ? themeItem !== null
                : popupItem !== null;

        if (!dirty || saving || !canAutoSave || autoSavePaused || !latestData || actionBusy) {
            return;
        }

        const timer = window.setTimeout(() => {
            void save(latestData, true);
        }, 2500);

        return () => window.clearTimeout(timer);
    }, [dirty, saving, currentId, autoSavePaused, latestData, title, actionBusy, meta, mode, themeItem, popupItem]);

    useEffect(() => {
        const root = document.getElementById('pagebuilder-editor');

        if (!root) {
            return;
        }

        const labelPuckControls = () => {
            const frame = root.querySelector<HTMLIFrameElement>('iframe#preview-frame');

            if (frame && !frame.getAttribute('title')) {
                frame.setAttribute('title', 'Page preview');
            }

            root.querySelectorAll<HTMLElement>('header').forEach((header) => {
                if (!header.hasAttribute('role')) {
                    header.setAttribute('role', 'presentation');
                }
            });

            root.querySelectorAll<HTMLElement>('span[aria-label="loading"]').forEach((loader) => {
                if (!loader.hasAttribute('role')) {
                    loader.setAttribute('role', 'status');
                }
            });

            root.querySelectorAll<HTMLSelectElement>('select').forEach((select) => {
                if (select.getAttribute('aria-label') || select.getAttribute('aria-labelledby')) {
                    return;
                }

                if (select.closest('[class*="ViewportControls"]')) {
                    select.setAttribute('aria-label', 'Viewport zoom');
                }
            });
        };

        labelPuckControls();

        const observer = new MutationObserver(labelPuckControls);
        observer.observe(root, { childList: true, subtree: true, attributes: true, attributeFilter: ['aria-label', 'role', 'title'] });

        return () => observer.disconnect();
    }, []);

    const previewWidget = useCallback(
        (type: string, props: Record<string, unknown>) => api.widgetPreview(type, props),
        [api],
    );

    const puckConfig = useMemo(
        () => createPuckConfig(customWidgets, previewWidget),
        [customWidgets, previewWidget],
    );

    const pageCss = useMemo(() => buildPageCss(latestData ?? data, design), [latestData, data, design]);

    const pickMedia = useCallback(
        () =>
            new Promise<PickedMedia>((resolve) => {
                pickerResolver.current = resolve;
                setPickerOpen(true);
            }),
        [],
    );
    const pickerApi = useMemo<MediaPickerApi>(() => ({ pick: pickMedia }), [pickMedia]);

    const closePicker = () => {
        const resolver = pickerResolver.current;
        pickerResolver.current = null;
        setPickerOpen(false);
        resolver?.(null);
    };

    const selectMedia = (media: MediaRecord) => {
        const resolver = pickerResolver.current;
        pickerResolver.current = null;
        setPickerOpen(false);
        resolver?.({ url: media.url, alt: media.alt });
    };

    const onSelect = (value: string) => {
        if (value === '') {
            startNew();
            return;
        }

        const page = pages.find((item) => item.id === Number(value));

        if (page) {
            loadPage(page);
        }
    };

    const applyTemplate = (next: Data) => {
        lastSavedJson.current = '';
        setData(next);
        setLatestData(next);
        setEditorKey((key) => key + 1);
        setDirty(true);
        setNotice('');
        setError('');
        setActiveModal(null);
    };

    if (loading) {
        return <div className="pf-loading">Loading editor...</div>;
    }

    if (!data || !latestData) {
        return <div className="pf-loading">{error || 'Unable to load editor.'}</div>;
    }

    const currentPage = mode === 'page' && currentId !== null ? pages.find((page) => page.id === currentId) : undefined;
    const isPublished = currentPage?.status === 'published';
    const busy = saving || actionBusy;

    return (
        <MediaPickerContext.Provider value={pickerApi}>
            <div className="pf-editor">
                <style>{pageCss}</style>

            <div className="pf-toolbar">
                <span className="pf-toolbar__brand">PageForge</span>

                {mode === 'page' && (
                    <>
                        <select
                            className="pf-toolbar__select"
                            aria-label="Page"
                            value={currentId === null ? '' : currentId}
                            onChange={(event) => onSelect(event.target.value)}
                            disabled={busy}
                        >
                            {currentId === null && <option value="">New page</option>}
                            {pages.map((page) => (
                                <option key={page.id} value={page.id}>
                                    {page.title} ({statusLabel(page)})
                                </option>
                            ))}
                        </select>

                        <input
                            className="pf-toolbar__title"
                            type="text"
                            aria-label="Title"
                            placeholder="Page title"
                            value={title}
                            onChange={(event) => {
                                setTitle(event.target.value);
                                setDirty(true);
                            }}
                            disabled={busy}
                        />

                        <div className="pf-toolbar__group">
                            <button className="pf-toolbar__button" type="button" onClick={startNew} disabled={busy}>
                                New page
                            </button>
                            <button
                                className="pf-toolbar__button"
                                type="button"
                                onClick={() => void save(latestData)}
                                disabled={busy}
                            >
                                Save draft
                            </button>
                            <button
                                className="pf-toolbar__button pf-toolbar__button--primary"
                                type="button"
                                onClick={() => setPublishOpen(true)}
                                disabled={busy}
                            >
                                Publish
                            </button>
                            {isPublished && (
                                <button
                                    className="pf-toolbar__button pf-toolbar__button--danger"
                                    type="button"
                                    onClick={() => void unpublish()}
                                    disabled={busy}
                                >
                                    Unpublish
                                </button>
                            )}
                            {currentPage?.public_url ? (
                                <a
                                    className="pf-toolbar__button"
                                    href={currentPage.public_url}
                                    target="_blank"
                                    rel="noreferrer"
                                    style={{ display: 'inline-flex', alignItems: 'center', textDecoration: 'none', color: 'inherit' }}
                                >
                                    Preview
                                </a>
                            ) : (
                                <button className="pf-toolbar__button" type="button" disabled title="Publish the page to preview it">
                                    Preview
                                </button>
                            )}
                        </div>

                        <div className="pf-toolbar__group">
                            <button className="pf-toolbar__button" type="button" onClick={() => setActiveModal('revisions')} disabled={busy}>
                                Revisions
                            </button>
                            <button className="pf-toolbar__button" type="button" onClick={() => setActiveModal('media')} disabled={busy}>
                                Media
                            </button>
                            <button className="pf-toolbar__button" type="button" onClick={() => setActiveModal('design')} disabled={busy}>
                                Design
                            </button>
                            <button className="pf-toolbar__button" type="button" onClick={() => setActiveModal('templates')} disabled={busy}>
                                Templates
                            </button>
                            <button className="pf-toolbar__button" type="button" onClick={() => setActiveModal('seo')} disabled={busy}>
                                SEO
                            </button>
                            <button className="pf-toolbar__button" type="button" onClick={() => setActiveModal('theme')} disabled={busy}>
                                Theme
                            </button>
                            <button className="pf-toolbar__button" type="button" onClick={() => setActiveModal('popups')} disabled={busy}>
                                Popups
                            </button>
                        </div>
                    </>
                )}

                {mode !== 'page' && (
                    <>
                        <span className="pf-status">
                            {mode === 'theme' ? `Theme: ${themeItem?.type ?? ''}` : 'Popup'}
                        </span>
                        <input
                            className="pf-toolbar__title"
                            type="text"
                            aria-label="Name"
                            placeholder={mode === 'theme' ? 'Template name' : 'Popup name'}
                            value={title}
                            onChange={(event) => {
                                setTitle(event.target.value);
                                setDirty(true);
                            }}
                            disabled={busy}
                        />
                        <div className="pf-toolbar__group">
                            <button
                                className="pf-toolbar__button pf-toolbar__button--primary"
                                type="button"
                                onClick={() => void save(latestData)}
                                disabled={busy}
                            >
                                Save
                            </button>
                            <button
                                className="pf-toolbar__button"
                                type="button"
                                onClick={() => {
                                    window.location.href = window.location.pathname;
                                }}
                            >
                                Back to pages
                            </button>
                            <button className="pf-toolbar__button" type="button" onClick={() => setActiveModal('media')} disabled={busy}>
                                Media
                            </button>
                            <button className="pf-toolbar__button" type="button" onClick={() => setActiveModal('design')} disabled={busy}>
                                Design
                            </button>
                        </div>
                    </>
                )}

                {saving && <span className="pf-status">Saving...</span>}
                {!saving && notice && <span className="pf-status" role="status">{notice}</span>}
                {dirty && !saving && <span className="pf-status">Unsaved changes</span>}
                {error && <span className="pf-error" role="alert" title={error}>{error}</span>}
            </div>

            <Puck
                key={editorKey}
                config={puckConfig}
                data={data}
                height="calc(100vh - 56px)"
                onChange={(next) => handlePuckChange(next as Data)}
                onPublish={(puckData) => {
                    void save(puckData as Data);
                }}
            />

            {publishOpen && (
                <Modal title="Publish page" onClose={() => setPublishOpen(false)}>
                    <p style={{ marginTop: 0 }}>
                        Save the current draft and make it live. Choose an optional future time to schedule it.
                    </p>
                    <div className="pf-form-row">
                        <label htmlFor="pf-schedule-at">Schedule (optional)</label>
                        <input
                            id="pf-schedule-at"
                            className="pf-input"
                            type="datetime-local"
                            value={scheduleAt}
                            onChange={(event) => setScheduleAt(event.target.value)}
                        />
                    </div>
                    <div className="pf-toolbar__group">
                        <button
                            className="pf-toolbar__button pf-toolbar__button--primary"
                            type="button"
                            onClick={() => void publish(null)}
                            disabled={actionBusy || saving}
                        >
                            Publish now
                        </button>
                        <button
                            className="pf-toolbar__button"
                            type="button"
                            onClick={() => void publish(scheduleAt ? new Date(scheduleAt).toISOString() : null)}
                            disabled={actionBusy || saving || !scheduleAt}
                        >
                            Schedule
                        </button>
                    </div>
                    {error && <p className="pf-error" role="alert">{error}</p>}
                </Modal>
            )}

            {activeModal === 'media' && <MediaPanel api={api} onClose={() => setActiveModal(null)} />}

            {activeModal === 'design' && (
                <DesignPanel
                    api={api}
                    onClose={() => setActiveModal(null)}
                    onSaved={(next) => setDesign(next)}
                />
            )}

            {activeModal === 'templates' && (
                <TemplatesPanel
                    api={api}
                    currentData={latestData}
                    onClose={() => setActiveModal(null)}
                    onApply={applyTemplate}
                />
            )}

            {activeModal === 'revisions' && (
                <RevisionsPanel
                    api={api}
                    pageId={currentId}
                    onClose={() => setActiveModal(null)}
                    onRestored={(page) => {
                        upsertPage(page);
                        loadPage(page);
                        setActiveModal(null);
                        setNotice('Revision restored');
                    }}
                />
            )}

            {activeModal === 'seo' && (
                <SeoPanel
                    meta={meta}
                    onClose={() => setActiveModal(null)}
                    onSave={(next) => {
                        setMeta(next);
                        setDirty(true);
                        setActiveModal(null);
                        setNotice('SEO settings updated — save to apply');
                    }}
                />
            )}

            {activeModal === 'theme' && <ThemeBuilderPanel api={api} onClose={() => setActiveModal(null)} />}

            {activeModal === 'popups' && <PopupsPanel api={api} onClose={() => setActiveModal(null)} />}

            {pickerOpen && (
                <MediaPanel
                    api={api}
                    title="Choose media"
                    onSelect={selectMedia}
                    onClose={closePicker}
                />
            )}
            </div>
        </MediaPickerContext.Provider>
    );
}
