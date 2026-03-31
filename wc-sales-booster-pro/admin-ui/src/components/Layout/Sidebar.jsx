import React, { useState } from 'react';
import { NavLink } from 'react-router-dom';
import { MODULE_CATEGORIES, MODULES } from '../../utils/constants';

const CATEGORY_ICONS = {
  urgency: '⏰',
  social: '👥',
  trust: '🛡️',
  value: '💰',
  engagement: '⚡',
  personalization: '👤',
  shipping: '🚚',
  content: '📄',
  reviews: '⭐',
  gamification: '🎁',
  friction: '🔄',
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

  // Filter out empty categories.
  const activeCategories = categoryOrder.filter(
    (catId) => MODULE_CATEGORIES[catId] && (modulesByCategory[catId] || []).length > 0
  );

  return (
    <aside className={`wsb-sidebar ${open ? 'wsb-sidebar--open' : ''}`}>
      {/* Header */}
      <div className="wsb-sidebar__header">
        <div className="wsb-sidebar__logo">
          <span className="wsb-sidebar__logo-icon">SB</span>
          <span>Sales Booster</span>
        </div>
        <button className="wsb-sidebar__close" onClick={onClose} aria-label="Close menu">✕</button>
      </div>

      {/* Nav */}
      <nav className="wsb-sidebar__nav">
        <NavLink to="/" end className={({ isActive }) => `wsb-sidebar__link ${isActive ? 'wsb-sidebar__link--active' : ''}`} onClick={onClose}>
          <span className="wsb-sidebar__link-icon">📊</span>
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
                  <span className="wsb-sidebar__link-icon">{CATEGORY_ICONS[catId] || '•'}</span>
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

      {/* Bottom links */}
      <div className="wsb-sidebar__bottom">
        <NavLink to="/size-guides" className={({ isActive }) => `wsb-sidebar__link ${isActive ? 'wsb-sidebar__link--active' : ''}`} onClick={onClose}>
          <span className="wsb-sidebar__link-icon">📏</span>
          Size Guides
        </NavLink>
        <NavLink to="/analytics" className={({ isActive }) => `wsb-sidebar__link ${isActive ? 'wsb-sidebar__link--active' : ''}`} onClick={onClose}>
          <span className="wsb-sidebar__link-icon">📈</span>
          Analytics
        </NavLink>
        <NavLink to="/settings" className={({ isActive }) => `wsb-sidebar__link ${isActive ? 'wsb-sidebar__link--active' : ''}`} onClick={onClose}>
          <span className="wsb-sidebar__link-icon">⚙️</span>
          Settings
        </NavLink>
        <NavLink to="/health" className={({ isActive }) => `wsb-sidebar__link ${isActive ? 'wsb-sidebar__link--active' : ''}`} onClick={onClose}>
          <span className="wsb-sidebar__link-icon">💚</span>
          Health
        </NavLink>
        <div className="wsb-sidebar__divider" />
        <a href={window.wsbAdmin?.adminUrl || '/wp-admin/'} className="wsb-sidebar__link wsb-sidebar__link--wp">
          <span className="wsb-sidebar__link-icon">←</span>
          Back to WordPress
        </a>
      </div>
    </aside>
  );
}
