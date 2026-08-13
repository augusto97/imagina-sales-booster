import React from 'react';

/**
 * Content wrapper.
 *
 * Horizontal gutters come from the WordPress admin canvas now, so this only
 * adds vertical rhythm between the page header and the content.
 */
export default function ContentArea({ children }) {
  return <div className="wsb-content">{children}</div>;
}
