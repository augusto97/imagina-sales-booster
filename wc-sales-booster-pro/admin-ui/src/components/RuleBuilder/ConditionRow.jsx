import React from 'react';

export default function ConditionRow({ rule, conditionTypes, onChange, onRemove }) {
    const selectedType = conditionTypes.find((ct) => ct.id === rule.type) || null;

    const categories = [...new Set(conditionTypes.map((ct) => ct.category))];
    const grouped = categories.reduce((acc, cat) => {
        acc[cat] = conditionTypes.filter((ct) => ct.category === cat);
        return acc;
    }, {});

    const handleTypeChange = (type) => {
        const ct = conditionTypes.find((t) => t.id === type);
        onChange({
            type,
            operator: ct && ct.operators[0] ? ct.operators[0] : 'is',
            value: '',
        });
    };

    const renderValueInput = () => {
        if (!selectedType) return null;

        const { valueType, valueOptions } = selectedType;

        switch (valueType) {
            case 'boolean':
                return (
                    <select
                        className="wsb-select"
                        value={rule.value === true || rule.value === 'true' ? 'true' : 'false'}
                        onChange={(e) => onChange({ ...rule, value: e.target.value === 'true' })}
                    >
                        <option value="true">Yes</option>
                        <option value="false">No</option>
                    </select>
                );

            case 'select':
                return (
                    <select
                        className="wsb-select"
                        value={rule.value || ''}
                        onChange={(e) => onChange({ ...rule, value: e.target.value })}
                    >
                        <option value="">Select...</option>
                        {(valueOptions || []).map((opt) => (
                            <option key={opt} value={opt}>
                                {opt}
                            </option>
                        ))}
                    </select>
                );

            case 'multiselect':
                return (
                    <select
                        className="wsb-select"
                        multiple
                        value={Array.isArray(rule.value) ? rule.value : []}
                        onChange={(e) => {
                            const selected = Array.from(e.target.selectedOptions, (o) => o.value);
                            onChange({ ...rule, value: selected });
                        }}
                    >
                        {(valueOptions || []).map((opt) => (
                            <option key={opt} value={opt}>
                                {opt}
                            </option>
                        ))}
                    </select>
                );

            case 'number':
                if (rule.operator === 'between') {
                    const val = typeof rule.value === 'object' ? rule.value : { min: '', max: '' };
                    return (
                        <div className="wsb-condition-row__between">
                            <input
                                type="number"
                                className="wsb-input"
                                placeholder="Min"
                                value={val.min || ''}
                                onChange={(e) =>
                                    onChange({ ...rule, value: { ...val, min: e.target.value } })
                                }
                            />
                            <span>and</span>
                            <input
                                type="number"
                                className="wsb-input"
                                placeholder="Max"
                                value={val.max || ''}
                                onChange={(e) =>
                                    onChange({ ...rule, value: { ...val, max: e.target.value } })
                                }
                            />
                        </div>
                    );
                }
                return (
                    <input
                        type="number"
                        className="wsb-input"
                        value={rule.value || ''}
                        onChange={(e) => onChange({ ...rule, value: e.target.value })}
                        placeholder="Value"
                    />
                );

            case 'date_range':
                const dateVal = typeof rule.value === 'object' ? rule.value : { start: '', end: '' };
                return (
                    <div className="wsb-condition-row__between">
                        <input
                            type="date"
                            className="wsb-input"
                            value={dateVal.start || ''}
                            onChange={(e) =>
                                onChange({ ...rule, value: { ...dateVal, start: e.target.value } })
                            }
                        />
                        <span>to</span>
                        <input
                            type="date"
                            className="wsb-input"
                            value={dateVal.end || ''}
                            onChange={(e) =>
                                onChange({ ...rule, value: { ...dateVal, end: e.target.value } })
                            }
                        />
                    </div>
                );

            case 'time_range':
                const timeVal = typeof rule.value === 'object' ? rule.value : { from: '', to: '' };
                return (
                    <div className="wsb-condition-row__between">
                        <input
                            type="time"
                            className="wsb-input"
                            value={timeVal.from || ''}
                            onChange={(e) =>
                                onChange({ ...rule, value: { ...timeVal, from: e.target.value } })
                            }
                        />
                        <span>to</span>
                        <input
                            type="time"
                            className="wsb-input"
                            value={timeVal.to || ''}
                            onChange={(e) =>
                                onChange({ ...rule, value: { ...timeVal, to: e.target.value } })
                            }
                        />
                    </div>
                );

            case 'key_value':
                const kvVal = typeof rule.value === 'object' ? rule.value : { key: '', value: '' };
                return (
                    <div className="wsb-condition-row__between">
                        <input
                            type="text"
                            className="wsb-input"
                            placeholder="Meta key"
                            value={kvVal.key || ''}
                            onChange={(e) =>
                                onChange({ ...rule, value: { ...kvVal, key: e.target.value } })
                            }
                        />
                        {rule.operator === 'value_is' && (
                            <input
                                type="text"
                                className="wsb-input"
                                placeholder="Value"
                                value={kvVal.value || ''}
                                onChange={(e) =>
                                    onChange({ ...rule, value: { ...kvVal, value: e.target.value } })
                                }
                            />
                        )}
                    </div>
                );

            case 'product_search':
            case 'category_picker':
            case 'tag_picker':
            case 'role_picker':
                // TODO: Enhanced picker components
                return (
                    <input
                        type="text"
                        className="wsb-input"
                        value={Array.isArray(rule.value) ? rule.value.join(', ') : rule.value || ''}
                        onChange={(e) => {
                            const val = e.target.value.includes(',')
                                ? e.target.value.split(',').map((v) => v.trim())
                                : e.target.value;
                            onChange({ ...rule, value: val });
                        }}
                        placeholder="Enter IDs separated by commas"
                    />
                );

            default:
                return (
                    <input
                        type="text"
                        className="wsb-input"
                        value={rule.value || ''}
                        onChange={(e) => onChange({ ...rule, value: e.target.value })}
                        placeholder="Value"
                    />
                );
        }
    };

    return (
        <div className="wsb-condition-row">
            <select
                className="wsb-select wsb-condition-row__type"
                value={rule.type || ''}
                onChange={(e) => handleTypeChange(e.target.value)}
            >
                <option value="">Select condition...</option>
                {Object.entries(grouped).map(([cat, types]) => (
                    <optgroup key={cat} label={cat.charAt(0).toUpperCase() + cat.slice(1)}>
                        {types.map((ct) => (
                            <option key={ct.id} value={ct.id}>
                                {ct.label}
                            </option>
                        ))}
                    </optgroup>
                ))}
            </select>

            {selectedType && (
                <select
                    className="wsb-select wsb-condition-row__operator"
                    value={rule.operator || ''}
                    onChange={(e) => onChange({ ...rule, operator: e.target.value })}
                >
                    {selectedType.operators.map((op) => (
                        <option key={op} value={op}>
                            {op.replace(/_/g, ' ')}
                        </option>
                    ))}
                </select>
            )}

            <div className="wsb-condition-row__value">{renderValueInput()}</div>

            <button
                className="wsb-btn wsb-btn--icon wsb-btn--danger"
                onClick={onRemove}
                title="Remove condition"
            >
                &times;
            </button>
        </div>
    );
}
