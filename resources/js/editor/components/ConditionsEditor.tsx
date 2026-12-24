export type ConditionRuleType = { type: string; value: string };
export type ConditionsValue = { match: string; rules: ConditionRuleType[] };

type ConditionsEditorProps = {
    value: ConditionsValue;
    onChange: (next: ConditionsValue) => void;
};

export function ConditionsEditor({ value, onChange }: ConditionsEditorProps) {
    const rules = Array.isArray(value.rules) ? value.rules : [];

    const updateRule = (index: number, patch: Partial<ConditionRuleType>) => {
        onChange({
            ...value,
            rules: rules.map((rule, i) => (i === index ? { ...rule, ...patch } : rule)),
        });
    };

    return (
        <div className="pf-conditions">
            <div className="pf-form-row">
                <label>Match</label>
                <select
                    className="pf-input"
                    value={value.match || 'all'}
                    onChange={(event) => onChange({ ...value, match: event.target.value })}
                >
                    <option value="all">All rules</option>
                    <option value="any">Any rule</option>
                </select>
            </div>
            {rules.length === 0 && <p className="pf-list__meta">No rules — applies to every page.</p>}
            {rules.map((rule, index) => (
                <div className="pf-toolbar__group" key={index} style={{ marginBottom: 6 }}>
                    <select
                        className="pf-input"
                        aria-label="Condition type"
                        value={rule.type || 'all'}
                        onChange={(event) => updateRule(index, { type: event.target.value })}
                    >
                        <option value="all">Every page</option>
                        <option value="page">Exact page slug</option>
                        <option value="prefix">Slug starts with</option>
                    </select>
                    {rule.type !== 'all' && (
                        <input
                            className="pf-input"
                            aria-label="Condition value"
                            type="text"
                            placeholder={rule.type === 'page' ? 'about-us' : 'blog'}
                            value={rule.value ?? ''}
                            onChange={(event) => updateRule(index, { value: event.target.value })}
                            style={{ flex: 1 }}
                        />
                    )}
                    <button
                        className="pf-mini-button pf-mini-button--danger"
                        type="button"
                        onClick={() => onChange({ ...value, rules: rules.filter((_, i) => i !== index) })}
                    >
                        Remove
                    </button>
                </div>
            ))}
            <button
                className="pf-mini-button"
                type="button"
                onClick={() => onChange({ ...value, rules: [...rules, { type: 'page', value: '' }] })}
            >
                Add rule
            </button>
        </div>
    );
}
