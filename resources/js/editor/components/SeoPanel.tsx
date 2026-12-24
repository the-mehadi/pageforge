import { useState } from 'react';
import { MediaUrlField } from './MediaUrlField';
import { Modal } from './Modal';

type SeoPanelProps = {
    meta: Record<string, unknown>;
    onClose: () => void;
    onSave: (meta: Record<string, unknown>) => void;
};

export function SeoPanel({ meta, onClose, onSave }: SeoPanelProps) {
    const [seoTitle, setSeoTitle] = useState(typeof meta.seo_title === 'string' ? meta.seo_title : '');
    const [description, setDescription] = useState(typeof meta.description === 'string' ? meta.description : '');
    const [ogImage, setOgImage] = useState(typeof meta.og_image === 'string' ? meta.og_image : '');

    const save = () => {
        onSave({
            ...meta,
            seo_title: seoTitle.trim(),
            description: description.trim(),
            og_image: ogImage.trim(),
        });
    };

    return (
        <Modal
            title="SEO settings"
            onClose={onClose}
            footer={
                <button className="pf-toolbar__button pf-toolbar__button--primary" type="button" onClick={save}>
                    Apply
                </button>
            }
        >
            <div className="pf-form-row">
                <label htmlFor="pf-seo-title">SEO title</label>
                <input
                    id="pf-seo-title"
                    className="pf-input"
                    type="text"
                    value={seoTitle}
                    onChange={(event) => setSeoTitle(event.target.value)}
                    placeholder="Leave empty to use page title"
                />
            </div>
            <div className="pf-form-row">
                <label htmlFor="pf-seo-description">Meta description</label>
                <textarea
                    id="pf-seo-description"
                    className="pf-input"
                    rows={3}
                    style={{ height: 'auto', padding: '8px' }}
                    value={description}
                    onChange={(event) => setDescription(event.target.value)}
                    placeholder="Short description for search engines"
                />
            </div>
            <div className="pf-form-row">
                <label>Social share image</label>
                <MediaUrlField value={ogImage} onChange={setOgImage} label="Social image" />
            </div>
            <p className="pf-list__meta">Changes apply to the live page after you save and publish.</p>
        </Modal>
    );
}
