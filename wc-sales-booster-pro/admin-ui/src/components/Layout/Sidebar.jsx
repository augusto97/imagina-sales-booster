import React, { useState } from 'react';
import { NavLink } from 'react-router-dom';
import { MODULE_CATEGORIES, MODULES } from '../../utils/constants';

const Icon = ({ d, size = 18 }) => (
  <svg width={size} height={size} viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round">{d}</svg>
);

const CATEGORY_ICONS = {
  urgency: <Icon d={<><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></>} />,
  social: <Icon d={<><path d="M17 21v-2a4 4 0 00-4-4H5a4 4 0 00-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 00-3-3.87"/><path d="M16 3.13a4 4 0 010 7.75"/></>} />,
  trust: <Icon d={<path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/>} />,
  value: <Icon d={<><path d="M20.59 13.41l-7.17 7.17a2 2 0 01-2.83 0L2 12V2h10l8.59 8.59a2 2 0 010 2.82z"/><line x1="7" y1="7" x2="7.01" y2="7"/></>} />,
  engagement: <Icon d={<polygon points="13 2 3 14 12 14 11 22 21 10 12 10 13 2"/>} />,
  personalization: <Icon d={<><path d="M20 21v-2a4 4 0 00-4-4H8a4 4 0 00-4 4v2"/><circle cx="12" cy="7" r="4"/></>} />,
  shipping: <Icon d={<><rect x="1" y="3" width="15" height="13"/><polygon points="16 8 20 8 23 11 23 16 16 16 16 8"/><circle cx="5.5" cy="18.5" r="2.5"/><circle cx="18.5" cy="18.5" r="2.5"/></>} />,
  content: <Icon d={<><rect x="3" y="3" width="18" height="18" rx="2" ry="2"/><line x1="3" y1="9" x2="21" y2="9"/><line x1="9" y1="21" x2="9" y2="9"/></>} />,
  reviews: <Icon d={<polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/>} />,
  gamification: <Icon d={<><polyline points="20 12 20 22 4 22 4 12"/><rect x="2" y="7" width="20" height="5"/><line x1="12" y1="22" x2="12" y2="7"/></>} />,
  friction: <Icon d={<><polyline points="4 14 10 14 10 20"/><polyline points="20 10 14 10 14 4"/><line x1="14" y1="10" x2="21" y2="3"/><line x1="3" y1="21" x2="10" y2="14"/></>} />,
};

const NAV_ICONS = {
  dashboard: <Icon d={<><rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="14" y="14" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/></>} />,
  sizeGuides: <Icon d={<><path d="M14 2H6a2 2 0 00-2 2v16a2 2 0 002 2h12a2 2 0 002-2V8z"/><polyline points="14 2 14 8 20 8"/></>} />,
  analytics: <Icon d={<><line x1="18" y1="20" x2="18" y2="10"/><line x1="12" y1="20" x2="12" y2="4"/><line x1="6" y1="20" x2="6" y2="14"/></>} />,
  settings: <Icon d={<><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 00.33 1.82l.06.06a2 2 0 010 2.83 2 2 0 01-2.83 0l-.06-.06a1.65 1.65 0 00-1.82-.33 1.65 1.65 0 00-1 1.51V21a2 2 0 01-4 0v-.09A1.65 1.65 0 009 19.4a1.65 1.65 0 00-1.82.33l-.06.06a2 2 0 01-2.83-2.83l.06-.06A1.65 1.65 0 004.68 15a1.65 1.65 0 00-1.51-1H3a2 2 0 010-4h.09A1.65 1.65 0 004.6 9a1.65 1.65 0 00-.33-1.82l-.06-.06a2 2 0 012.83-2.83l.06.06A1.65 1.65 0 009 4.68a1.65 1.65 0 001-1.51V3a2 2 0 014 0v.09a1.65 1.65 0 001 1.51 1.65 1.65 0 001.82-.33l.06-.06a2 2 0 012.83 2.83l-.06.06A1.65 1.65 0 0019.4 9a1.65 1.65 0 001.51 1H21a2 2 0 010 4h-.09a1.65 1.65 0 00-1.51 1z"/></>} />,
  health: <Icon d={<polyline points="22 12 18 12 15 21 9 3 6 12 2 12"/>} />,
  back: <Icon d={<><line x1="19" y1="12" x2="5" y2="12"/><polyline points="12 19 5 12 12 5"/></>} />,
};

const categoryOrder = [
  'urgency', 'social', 'trust', 'value', 'engagement',
  'personalization', 'shipping', 'content', 'reviews',
  'gamification', 'friction',
];

export default function Sidebar({ open, onClose }) {
  const [expanded, setExpanded] = useState({});

  const toggleSection = (id) => {
    setExpanded((prev) => ({ ...prev, [id]: !prev[id] }));
  };

  const modulesByCategory = {};
  MODULES.forEach((mod) => {
    if (!modulesByCategory[mod.category]) modulesByCategory[mod.category] = [];
    modulesByCategory[mod.category].push(mod);
  });

  const activeCategories = categoryOrder.filter(
    (catId) => MODULE_CATEGORIES[catId] && (modulesByCategory[catId] || []).length > 0
  );

  return (
    <aside className={`wsb-sidebar ${open ? 'wsb-sidebar--open' : ''}`}>
      <div className="wsb-sidebar__header">
        <div className="wsb-sidebar__logo">
          <span className="wsb-sidebar__logo-icon">SB</span>
          <span>Sales Booster Pro</span>
        </div>
        <button className="wsb-sidebar__close" onClick={onClose} aria-label="Close menu">
          <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
        </button>
      </div>

      <nav className="wsb-sidebar__nav">
        <NavLink to="/" end className={({ isActive }) => `wsb-sidebar__link ${isActive ? 'wsb-sidebar__link--active' : ''}`} onClick={onClose}>
          <span className="wsb-sidebar__icon">{NAV_ICONS.dashboard}</span>
          Dashboard
        </NavLink>

        <div className="wsb-sidebar__divider" />

        {activeCategories.map((catId) => {
          const cat = MODULE_CATEGORIES[catId];
          const mods = modulesByCategory[catId] || [];
          const isOpen = expanded[catId];
          return (
            <div key={catId}>
              <button className={`wsb-sidebar__section ${isOpen ? 'wsb-sidebar__section--open' : ''}`} onClick={() => toggleSection(catId)}>
                <span className="wsb-sidebar__section-label">
                  <span className="wsb-sidebar__icon">{CATEGORY_ICONS[catId]}</span>
                  {cat.label}
                </span>
                <span className={`wsb-sidebar__chevron ${isOpen ? 'wsb-sidebar__chevron--open' : ''}`}>›</span>
              </button>
              {isOpen && mods.map((mod) => (
                <NavLink
                  key={mod.id}
                  to={`/module/${mod.id}`}
                  className={({ isActive }) => `wsb-sidebar__sub ${isActive ? 'wsb-sidebar__sub--active' : ''}`}
                  onClick={onClose}
                >
                  {mod.name}
                </NavLink>
              ))}
            </div>
          );
        })}
      </nav>

      <div className="wsb-sidebar__bottom">
        <NavLink to="/size-guides" className={({ isActive }) => `wsb-sidebar__link ${isActive ? 'wsb-sidebar__link--active' : ''}`} onClick={onClose}>
          <span className="wsb-sidebar__icon">{NAV_ICONS.sizeGuides}</span>
          Size Guides
        </NavLink>
        <NavLink to="/analytics" className={({ isActive }) => `wsb-sidebar__link ${isActive ? 'wsb-sidebar__link--active' : ''}`} onClick={onClose}>
          <span className="wsb-sidebar__icon">{NAV_ICONS.analytics}</span>
          Analytics
        </NavLink>
        <NavLink to="/settings" className={({ isActive }) => `wsb-sidebar__link ${isActive ? 'wsb-sidebar__link--active' : ''}`} onClick={onClose}>
          <span className="wsb-sidebar__icon">{NAV_ICONS.settings}</span>
          Settings
        </NavLink>
        <NavLink to="/health" className={({ isActive }) => `wsb-sidebar__link ${isActive ? 'wsb-sidebar__link--active' : ''}`} onClick={onClose}>
          <span className="wsb-sidebar__icon">{NAV_ICONS.health}</span>
          Health
        </NavLink>
        <div className="wsb-sidebar__divider" />
        <a href={window.wsbAdmin?.adminUrl || '/wp-admin/'} className="wsb-sidebar__link wsb-sidebar__link--back" onClick={onClose}>
          <span className="wsb-sidebar__icon">{NAV_ICONS.back}</span>
          Back to WordPress
        </a>
      </div>
    </aside>
  );
}
