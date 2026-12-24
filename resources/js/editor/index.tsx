import '@puckeditor/core/puck.css';
import '../../css/blocks.css';
import './styles.css';
import { StrictMode } from 'react';
import { createRoot } from 'react-dom/client';
import { Editor } from './Editor';

const root = document.getElementById('pagebuilder-editor');

if (root) {
    const csrfToken =
        root.dataset.csrfToken ||
        document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') ||
        '';

    createRoot(root).render(
        <StrictMode>
            <Editor
                apiBase={root.dataset.apiBase || '/admin/pagebuilder/api'}
                pageId={root.dataset.pageId ? Number(root.dataset.pageId) : null}
                mode={(root.dataset.editorMode as 'page' | 'theme' | 'popup') || 'page'}
                itemId={root.dataset.itemId ? Number(root.dataset.itemId) : null}
                csrfToken={csrfToken}
            />
        </StrictMode>,
    );
}
