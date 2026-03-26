import React from 'react';

const styles = {
  content: {
    flex: 1,
    padding: '24px 32px 32px',
    overflowY: 'auto',
  },
};

export default function ContentArea({ children }) {
  return <div style={styles.content}>{children}</div>;
}
