import React, { useState, useEffect } from 'react';
import ConditionGroup from './ConditionGroup';
import ExclusionList from './ExclusionList';
import SchedulePicker from './SchedulePicker';
import { apiFetch } from '../../utils/api';

export default function RuleBuilder({ rules, onChange }) {
    const [conditionTypes, setConditionTypes] = useState([]);
    const [activeTab, setActiveTab] = useState('conditions');

    useEffect(() => {
        apiFetch('condition-types').then(setConditionTypes).catch(() => {});
    }, []);

    const currentRules = rules || {
        status: 'active',
        logic: 'show_when',
        conditions: { relation: 'OR', groups: [] },
        exclusions: { relation: 'OR', rules: [] },
        schedule: {},
        priority: 10,
    };

    const update = (key, value) => {
        onChange({ ...currentRules, [key]: value });
    };

    const addGroup = () => {
        const groups = [...(currentRules.conditions.groups || [])];
        groups.push({ relation: 'AND', rules: [{ type: '', operator: 'is', value: '' }] });
        update('conditions', { ...currentRules.conditions, groups });
    };

    const updateGroup = (index, group) => {
        const groups = [...currentRules.conditions.groups];
        groups[index] = group;
        update('conditions', { ...currentRules.conditions, groups });
    };

    const removeGroup = (index) => {
        const groups = currentRules.conditions.groups.filter((_, i) => i !== index);
        update('conditions', { ...currentRules.conditions, groups });
    };

    const tabs = [
        { id: 'conditions', label: 'Conditions' },
        { id: 'exclusions', label: 'Exclusions' },
        { id: 'schedule', label: 'Schedule' },
    ];

    return (
        <div className="wsb-rule-builder">
            <div className="wsb-rule-builder__header">
                <div className="wsb-rule-builder__logic">
                    <label>
                        <select
                            value={currentRules.logic}
                            onChange={(e) => update('logic', e.target.value)}
                            className="wsb-select"
                        >
                            <option value="show_when">Show when</option>
                            <option value="hide_when">Hide when</option>
                        </select>
                    </label>
                    <span className="wsb-rule-builder__logic-text">
                        conditions are met
                    </span>
                </div>
                <div className="wsb-rule-builder__status">
                    <label className="wsb-rule-builder__status-label">
                        Status:
                        <select
                            value={currentRules.status}
                            onChange={(e) => update('status', e.target.value)}
                            className="wsb-select"
                        >
                            <option value="active">Active</option>
                            <option value="inactive">Inactive</option>
                        </select>
                    </label>
                    <label className="wsb-rule-builder__priority-label">
                        Priority:
                        <input
                            type="number"
                            value={currentRules.priority || 10}
                            onChange={(e) => update('priority', parseInt(e.target.value, 10))}
                            className="wsb-input"
                            min="1"
                            max="100"
                            style={{ width: '70px' }}
                        />
                    </label>
                </div>
            </div>

            <div className="wsb-rule-builder__tabs">
                {tabs.map((tab) => (
                    <button
                        key={tab.id}
                        className={`wsb-rule-builder__tab ${activeTab === tab.id ? 'wsb-rule-builder__tab--active' : ''}`}
                        onClick={() => setActiveTab(tab.id)}
                    >
                        {tab.label}
                    </button>
                ))}
            </div>

            <div className="wsb-rule-builder__content">
                {activeTab === 'conditions' && (
                    <div className="wsb-rule-builder__conditions">
                        {(currentRules.conditions.groups || []).map((group, index) => (
                            <React.Fragment key={index}>
                                {index > 0 && (
                                    <div className="wsb-rule-builder__or-divider">
                                        <select
                                            value={currentRules.conditions.relation}
                                            onChange={(e) =>
                                                update('conditions', {
                                                    ...currentRules.conditions,
                                                    relation: e.target.value,
                                                })
                                            }
                                            className="wsb-select wsb-select--small"
                                        >
                                            <option value="OR">OR</option>
                                            <option value="AND">AND</option>
                                        </select>
                                    </div>
                                )}
                                <ConditionGroup
                                    group={group}
                                    conditionTypes={conditionTypes}
                                    onChange={(g) => updateGroup(index, g)}
                                    onRemove={() => removeGroup(index)}
                                />
                            </React.Fragment>
                        ))}
                        <button className="wsb-btn wsb-btn--secondary" onClick={addGroup}>
                            + Add Condition Group
                        </button>
                        {(currentRules.conditions.groups || []).length === 0 && (
                            <p className="wsb-rule-builder__empty">
                                No conditions set. Module will show on all products.
                            </p>
                        )}
                    </div>
                )}

                {activeTab === 'exclusions' && (
                    <ExclusionList
                        exclusions={currentRules.exclusions}
                        conditionTypes={conditionTypes}
                        onChange={(exc) => update('exclusions', exc)}
                    />
                )}

                {activeTab === 'schedule' && (
                    <SchedulePicker
                        schedule={currentRules.schedule}
                        onChange={(s) => update('schedule', s)}
                    />
                )}
            </div>
        </div>
    );
}
