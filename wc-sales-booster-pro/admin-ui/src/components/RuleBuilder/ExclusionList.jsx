import React from 'react';
import ConditionRow from './ConditionRow';

export default function ExclusionList({ exclusions, conditionTypes, onChange }) {
    const rules = exclusions?.rules || [];

    const addRule = () => {
        onChange({
            ...exclusions,
            rules: [...rules, { type: '', operator: 'is', value: '' }],
        });
    };

    const updateRule = (index, rule) => {
        const updated = [...rules];
        updated[index] = rule;
        onChange({ ...exclusions, rules: updated });
    };

    const removeRule = (index) => {
        onChange({
            ...exclusions,
            rules: rules.filter((_, i) => i !== index),
        });
    };

    return (
        <div className="wsb-exclusion-list">
            <p className="wsb-exclusion-list__desc">
                Products matching any exclusion rule will never show this module, regardless
                of other conditions.
            </p>
            <div className="wsb-exclusion-list__rules">
                {rules.map((rule, index) => (
                    <React.Fragment key={index}>
                        {index > 0 && (
                            <div className="wsb-condition-group__and-label">OR</div>
                        )}
                        <ConditionRow
                            rule={rule}
                            conditionTypes={conditionTypes}
                            onChange={(r) => updateRule(index, r)}
                            onRemove={() => removeRule(index)}
                        />
                    </React.Fragment>
                ))}
            </div>
            <button className="wsb-btn wsb-btn--text" onClick={addRule}>
                + Add exclusion rule
            </button>
            {rules.length === 0 && (
                <p className="wsb-exclusion-list__empty">No exclusions set.</p>
            )}
        </div>
    );
}
