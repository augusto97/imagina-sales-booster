import React from 'react';

const VARIANT_MAP = {
  active: 'wsb-badge--active',
  inactive: 'wsb-badge--inactive',
  scheduled: 'wsb-badge--scheduled',
  info: 'wsb-badge--info',
  pending: 'wsb-badge--scheduled',
};

export default function Badge({ status = 'inactive', label }) {
  const displayLabel = label || status.charAt(0).toUpperCase() + status.slice(1);
  const className = `wsb-badge ${VARIANT_MAP[status] || VARIANT_MAP.inactive}`;

  return <span className={className}>{displayLabel}</span>;
}
