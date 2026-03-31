import React, { useState } from 'react';
import { useNavigate } from 'react-router-dom';

export default function TopBar({ onSearch, onMenuToggle }) {
  const [query, setQuery] = useState('');
  const navigate = useNavigate();

  const handleSearch = (e) => {
    const val = e.target.value;
    setQuery(val);
    if (onSearch) onSearch(val);
  };

  const handleKeyDown = (e) => {
    if (e.key === 'Escape') {
      setQuery('');
      if (onSearch) onSearch('');
    }
  };

  const clearSearch = () => {
    setQuery('');
    if (onSearch) onSearch('');
  };

  return (
    <div className="wsb-topbar">
      {/* Hamburger for mobile */}
      <button className="wsb-topbar__menu" onClick={onMenuToggle} aria-label="Menu">
        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2">
          <line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="18" x2="21" y2="18"/>
        </svg>
      </button>

      {/* Search */}
      <div className="wsb-topbar__search">
        <span className="wsb-topbar__search-icon">
          <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
        </span>
        <input
          className="wsb-topbar__search-input"
          type="text"
          placeholder="Search modules..."
          value={query}
          onChange={handleSearch}
          onKeyDown={handleKeyDown}
        />
        {query && (
          <button className="wsb-topbar__search-clear" onClick={clearSearch} aria-label="Clear search">✕</button>
        )}
      </div>

      {/* Actions */}
      <div className="wsb-topbar__actions">
        <a
          className="wsb-topbar__btn wsb-topbar__btn--wp"
          href={window.wsbAdmin?.adminUrl || '/wp-admin/'}
          title="Back to WordPress"
        >
          ← WP Admin
        </a>
        <button
          className="wsb-topbar__btn"
          title="Settings"
          onClick={() => navigate('/settings')}
        >
          <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 00.33 1.82l.06.06a2 2 0 010 2.83 2 2 0 01-2.83 0l-.06-.06a1.65 1.65 0 00-1.82-.33 1.65 1.65 0 00-1 1.51V21a2 2 0 01-4 0v-.09A1.65 1.65 0 009 19.4a1.65 1.65 0 00-1.82.33l-.06.06a2 2 0 01-2.83-2.83l.06-.06A1.65 1.65 0 004.68 15a1.65 1.65 0 00-1.51-1H3a2 2 0 010-4h.09A1.65 1.65 0 004.6 9a1.65 1.65 0 00-.33-1.82l-.06-.06a2 2 0 012.83-2.83l.06.06A1.65 1.65 0 009 4.68a1.65 1.65 0 001-1.51V3a2 2 0 014 0v.09a1.65 1.65 0 001 1.51 1.65 1.65 0 001.82-.33l.06-.06a2 2 0 012.83 2.83l-.06.06A1.65 1.65 0 0019.4 9a1.65 1.65 0 001.51 1H21a2 2 0 010 4h-.09a1.65 1.65 0 00-1.51 1z"/></svg>
        </button>
      </div>
    </div>
  );
}
