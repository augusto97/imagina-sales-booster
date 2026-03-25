import React from 'react';
import ConditionRow from './ConditionRow';

export default function ConditionGroup({ group, conditionTypes, onChange, onRemove }) {
    const rules = group.rules || [];

    const addRule = () => {
        onChange({
            ...group,
            rules: [...rules, { type: '', operator: 'is', value: '' }],
        });
    };

    const updateRule = (index, rule) => {
        const updated = [...rules];
        updated[index] = rule;
        onChange({ ...group, rules: updated });
    };

    const removeRule = (index) => {
        onChange({
            ...group,
            rules: rules.filter((_, i) => i !== index),
        });
    };

    return (
        <div className="wsb-condition-group">
            <div className="wsb-condition-group__header">
                <span className="wsb-condition-group__title">Condition Group</span>
                <button
                    className="wsb-btn wsb-btn--icon wsb-btn--danger"
                    onClick={onRemove}
                    title="Remove group"
                >
                    &times;
                </button>
            </div>
            <div className="wsb-condition-group__rules">
                {rules.map((rule, index) => (
                    <React.Fragment key={index}>
                        {index > 0 && (
                            <div className="wsb-condition-group__and-label">AND</div>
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
                + Add condition
            </button>
        </div>
    );
}
