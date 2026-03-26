import React from 'react';

const DAYS = [
    { value: 1, label: 'Mon' },
    { value: 2, label: 'Tue' },
    { value: 3, label: 'Wed' },
    { value: 4, label: 'Thu' },
    { value: 5, label: 'Fri' },
    { value: 6, label: 'Sat' },
    { value: 7, label: 'Sun' },
];

export default function SchedulePicker({ schedule, onChange }) {
    const s = schedule || {};

    const update = (key, value) => {
        onChange({ ...s, [key]: value });
    };

    const toggleDay = (day) => {
        const days = s.days || [];
        const updated = days.includes(day) ? days.filter((d) => d !== day) : [...days, day];
        update('days', updated);
    };

    return (
        <div className="wsb-schedule-picker">
            <div className="wsb-schedule-picker__section">
                <h4>Date Range</h4>
                <div className="wsb-schedule-picker__row">
                    <label>
                        Start:
                        <input
                            type="datetime-local"
                            className="wsb-input"
                            value={s.start || ''}
                            onChange={(e) => update('start', e.target.value)}
                        />
                    </label>
                    <label>
                        End:
                        <input
                            type="datetime-local"
                            className="wsb-input"
                            value={s.end || ''}
                            onChange={(e) => update('end', e.target.value)}
                        />
                    </label>
                </div>
            </div>

            <div className="wsb-schedule-picker__section">
                <h4>Active Days</h4>
                <div className="wsb-schedule-picker__days">
                    {DAYS.map((day) => (
                        <button
                            key={day.value}
                            className={`wsb-schedule-picker__day ${
                                (s.days || []).includes(day.value)
                                    ? 'wsb-schedule-picker__day--active'
                                    : ''
                            }`}
                            onClick={() => toggleDay(day.value)}
                        >
                            {day.label}
                        </button>
                    ))}
                </div>
                <p className="wsb-schedule-picker__hint">
                    Leave empty to show every day.
                </p>
            </div>

            <div className="wsb-schedule-picker__section">
                <h4>Active Hours</h4>
                <div className="wsb-schedule-picker__row">
                    <label>
                        From:
                        <input
                            type="time"
                            className="wsb-input"
                            value={s.hours?.from || ''}
                            onChange={(e) =>
                                update('hours', { ...(s.hours || {}), from: e.target.value })
                            }
                        />
                    </label>
                    <label>
                        To:
                        <input
                            type="time"
                            className="wsb-input"
                            value={s.hours?.to || ''}
                            onChange={(e) =>
                                update('hours', { ...(s.hours || {}), to: e.target.value })
                            }
                        />
                    </label>
                </div>
                <p className="wsb-schedule-picker__hint">
                    Leave empty to show all hours.
                </p>
            </div>
        </div>
    );
}
