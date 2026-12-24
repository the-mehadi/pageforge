import { useState } from 'react';
import { useMediaPicker } from './MediaPickerContext';

type MediaUrlFieldProps = {
    value?: string;
    onChange: (value: string) => void;
    label?: string;
};

export function MediaUrlField({ value = '', onChange, label }: MediaUrlFieldProps) {
    const picker = useMediaPicker();
    const [busy, setBusy] = useState(false);

    const choose = async () => {
        setBusy(true);

        try {
            const picked = await picker.pick();

            if (picked) {
                onChange(picked.url);
            }
        } finally {
            setBusy(false);
        }
    };

    return (
        <div className="pf-media-field">
            {value ? <img className="pf-media-field__thumb" src={value} alt="" /> : null}
            <div className="pf-media-field__row">
                <input
                    className="pf-input"
                    type="text"
                    aria-label={label ?? 'Image URL'}
                    value={value}
                    onChange={(event) => onChange(event.target.value)}
                    placeholder="https://... or /storage/..."
                />
                <button className="pf-mini-button" type="button" onClick={() => void choose()} disabled={busy}>
                    Media
                </button>
            </div>
        </div>
    );
}
