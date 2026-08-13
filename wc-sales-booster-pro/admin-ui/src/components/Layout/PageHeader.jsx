import React from 'react';

export default function PageHeader({ title, description, children }) {
  return (
    <div className="wsb-page-header">
      <div className="wsb-page-header__text">
        <h1 className="wsb-page-header__title">{title}</h1>
        {description && <p className="wsb-page-header__desc">{description}</p>}
      </div>
      {children && <div className="wsb-page-header__actions">{children}</div>}
    </div>
  );
}
