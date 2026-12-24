import type { Data } from '@puckeditor/core';

export type PageRecord = {
    id: number;
    title: string;
    slug: string;
    status: string;
    puck: Partial<Data> | null;
    meta: Record<string, unknown> | null;
    published_at: string | null;
    public_url: string | null;
    updated_at: string | null;
};

export type SavePayload = {
    title: string;
    data: Data;
    meta?: Record<string, unknown> | null;
    expected_updated_at?: string | null;
};

export type StarterTemplate = {
    id: string;
    name: string;
    slug: string;
    data: Partial<Data> | Record<string, unknown>;
    schema_version: number;
};

export type RevisionRecord = {
    id: number;
    label: string | null;
    created_at: string | null;
};

export type MediaRecord = {
    id: number;
    disk: string;
    path: string;
    url: string;
    filename: string;
    mime_type: string;
    size: number;
    width: number | null;
    height: number | null;
    alt: string | null;
    created_at: string | null;
};

export type DesignRecord = {
    colors?: { primary?: string; text?: string };
    fonts?: { base?: string };
};

export type TemplateRecord = {
    id: number;
    name: string;
    slug: string;
    data: Partial<Data> | Record<string, unknown>;
    schema_version: number;
    created_at: string | null;
};

export type WidgetDefinition = {
    type: string;
    label: string;
    category?: string;
    fields?: Record<string, unknown>;
    defaultProps?: Record<string, unknown>;
};

export class ApiError extends Error {
    status: number;
    errors: Record<string, string[]>;

    constructor(message: string, status: number, errors: Record<string, string[]> = {}) {
        super(message);
        this.name = 'ApiError';
        this.status = status;
        this.errors = errors;
    }
}

export function createApi(apiBase: string, csrfToken: string) {
    const request = async <T>(path: string, init?: RequestInit): Promise<T> => {
        const isForm = typeof FormData !== 'undefined' && init?.body instanceof FormData;
        const headers: Record<string, string> = {
            Accept: 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
            'X-CSRF-TOKEN': csrfToken,
        };

        if (!isForm && init?.body !== undefined) {
            headers['Content-Type'] = 'application/json';
        }

        const response = await fetch(`${apiBase}${path}`, {
            credentials: 'same-origin',
            ...init,
            headers: { ...headers, ...((init?.headers as Record<string, string> | undefined) ?? {}) },
        });

        if (response.status === 204) {
            return undefined as T;
        }

        const body = await response.json().catch(() => null);

        if (!response.ok) {
            const errors: Record<string, string[]> = body?.errors ?? {};
            const firstError = Object.values(errors)[0]?.[0];
            throw new ApiError(firstError ?? body?.message ?? `Request failed (${response.status})`, response.status, errors);
        }

        return body as T;
    };

    return {
        list: async (): Promise<PageRecord[]> => {
            const body = await request<{ data: PageRecord[] }>('/pages');
            return body.data;
        },
        show: (id: number): Promise<PageRecord> => request<{ data: PageRecord }>(`/pages/${id}`).then((body) => body.data),
        create: (payload: SavePayload): Promise<PageRecord> =>
            request<{ data: PageRecord }>('/pages', { method: 'POST', body: JSON.stringify(payload) }).then((body) => body.data),
        update: (id: number, payload: SavePayload): Promise<PageRecord> =>
            request<{ data: PageRecord }>(`/pages/${id}`, { method: 'PUT', body: JSON.stringify(payload) }).then((body) => body.data),
        publish: (id: number, scheduledAt?: string | null): Promise<PageRecord> =>
            request<{ data: PageRecord }>(`/pages/${id}/publish`, {
                method: 'POST',
                body: JSON.stringify({ scheduled_at: scheduledAt || null }),
            }).then((body) => body.data),
        unpublish: (id: number): Promise<PageRecord> =>
            request<{ data: PageRecord }>(`/pages/${id}/unpublish`, { method: 'POST', body: JSON.stringify({}) }).then(
                (body) => body.data,
            ),
        revisionsList: (pageId: number): Promise<RevisionRecord[]> =>
            request<{ data: RevisionRecord[] }>(`/pages/${pageId}/revisions`).then((body) => body.data),
        revisionRestore: (pageId: number, revisionId: number): Promise<PageRecord> =>
            request<{ data: PageRecord }>(`/pages/${pageId}/revisions/${revisionId}/restore`, {
                method: 'POST',
                body: JSON.stringify({}),
            }).then((body) => body.data),
        mediaList: (query = ''): Promise<MediaRecord[]> => {
            const suffix = query ? `?q=${encodeURIComponent(query)}` : '';
            return request<{ data: MediaRecord[] }>(`/media${suffix}`).then((body) => body.data);
        },
        uploadMedia: (file: File, alt = ''): Promise<MediaRecord> => {
            const form = new FormData();
            form.append('file', file);

            if (alt) {
                form.append('alt', alt);
            }

            return request<{ data: MediaRecord }>('/media', { method: 'POST', body: form }).then((body) => body.data);
        },
        updateMediaAlt: (id: number, alt: string): Promise<MediaRecord> =>
            request<{ data: MediaRecord }>(`/media/${id}`, { method: 'PUT', body: JSON.stringify({ alt }) }).then(
                (body) => body.data,
            ),
        deleteMedia: (id: number): Promise<void> => request<void>(`/media/${id}`, { method: 'DELETE' }),
        getDesign: (): Promise<DesignRecord> =>
            request<{ data: DesignRecord }>('/design').then((body) => body.data),
        saveDesign: (design: DesignRecord): Promise<DesignRecord> =>
            request<{ data: DesignRecord }>('/design', { method: 'PUT', body: JSON.stringify(design) }).then(
                (body) => body.data,
            ),
        templatesList: (): Promise<TemplateRecord[]> =>
            request<{ data: TemplateRecord[] }>('/templates').then((body) => body.data),
        createTemplate: (name: string, data: Data): Promise<TemplateRecord> =>
            request<{ data: TemplateRecord }>('/templates', { method: 'POST', body: JSON.stringify({ name, data }) }).then(
                (body) => body.data,
            ),
        deleteTemplate: (id: number): Promise<void> => request<void>(`/templates/${id}`, { method: 'DELETE' }),
        starterTemplatesList: (): Promise<StarterTemplate[]> =>
            request<{ data: StarterTemplate[] }>('/starter-templates').then((body) => body.data),
        widgetsList: (): Promise<WidgetDefinition[]> =>
            request<{ data: WidgetDefinition[] }>('/widgets').then((body) => body.data),
        widgetPreview: (type: string, props: Record<string, unknown>): Promise<string> =>
            request<{ html: string }>(`/widgets/${encodeURIComponent(type)}/preview`, {
                method: 'POST',
                body: JSON.stringify({ props }),
            }).then((body) => body.html),
    };
}

export type EditorApi = ReturnType<typeof createApi>;
