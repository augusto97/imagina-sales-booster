import React from 'react';

export default function Toggle({ checked, onChange, label, disabled = false }) {
  return (
    <label className="wsb-toggle">
      <input
        type="checkbox"
        className="wsb-toggle__input"
        checked={checked}
        onChange={(e) => onChange(e.target.checked)}
        disabled={disabled}
      />
      <span className="wsb-toggle__slider" />
      {label && <span className="wsb-toggle__label">{label}</span>}
    </label>
  );
}
