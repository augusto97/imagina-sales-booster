import React, { useState, useRef, useEffect, useCallback } from 'react';
import { apiFetch } from '../utils/api';

const styles = {
  wrapper: {
    position: 'relative',
    display: 'flex',
    flexDirection: 'column',
    gap: 8,
  },
  label: {
    fontSize: 'var(--wsb-text-sm, 13px)',
    fontWeight: 500,
    color: 'var(--wsb-gray-700, #374151)',
  },
  inputWrapper: {
    position: 'relative',
  },
  input: {
    width: '100%',
    padding: '8px 12px',
    fontSize: 'var(--wsb-text-sm, 13px)',
    border: '1px solid var(--wsb-gray-200, #E5E7EB)',
    borderRadius: 'var(--wsb-radius-sm, 6px)',
    color: 'var(--wsb-gray-900, #111827)',
    outline: 'none',
    fontFamily: 'var(--wsb-font, sans-serif)',
    boxSizing: 'border-box',
  },
  dropdown: {
    position: 'absolute',
    top: '100%',
    left: 0,
    right: 0,
    marginTop: 4,
    background: '#fff',
    border: '1px solid var(--wsb-gray-200, #E5E7EB)',
    borderRadius: 'var(--wsb-radius-sm, 6px)',
    boxShadow: 'var(--wsb-shadow-lg, 0 10px 15px rgba(0,0,0,0.1))',
    maxHeight: 240,
    overflowY: 'auto',
    zIndex: 100,
  },
  dropdownItem: {
    display: 'flex',
    alignItems: 'center',
    gap: 10,
    padding: '8px 12px',
    cursor: 'pointer',
    fontSize: 'var(--wsb-text-sm, 13px)',
    color: 'var(--wsb-gray-900, #111827)',
    transition: 'background 0.1s',
  },
  dropdownItemHover: {
    background: 'var(--wsb-gray-50, #F9FAFB)',
  },
  productImage: {
    width: 32,
    height: 32,
    borderRadius: 4,
    objectFit: 'cover',
    background: 'var(--wsb-gray-100, #F3F4F6)',
    flexShrink: 0,
  },
  productInfo: {
    flex: 1,
    minWidth: 0,
  },
  productName: {
    fontSize: 'var(--wsb-text-sm, 13px)',
    fontWeight: 500,
    color: 'var(--wsb-gray-900, #111827)',
    whiteSpace: 'nowrap',
    overflow: 'hidden',
    textOverflow: 'ellipsis',
  },
  productPrice: {
    fontSize: 'var(--wsb-text-xs, 12px)',
    color: 'var(--wsb-gray-500, #6B7280)',
  },
  noResults: {
    padding: '12px 16px',
    fontSize: 'var(--wsb-text-sm, 13px)',
    color: 'var(--wsb-gray-500, #6B7280)',
    textAlign: 'center',
  },
  loading: {
    padding: '12px 16px',
    fontSize: 'var(--wsb-text-sm, 13px)',
    color: 'var(--wsb-gray-500, #6B7280)',
    textAlign: 'center',
  },
  pills: {
    display: 'flex',
    flexWrap: 'wrap',
    gap: 6,
  },
  pill: {
    display: 'inline-flex',
    alignItems: 'center',
    gap: 6,
    padding: '4px 10px',
    background: 'var(--wsb-primary-50, #EEF2FF)',
    color: 'var(--wsb-primary-700, #4338CA)',
    borderRadius: 'var(--wsb-radius-sm, 6px)',
    fontSize: 'var(--wsb-text-xs, 12px)',
    fontWeight: 500,
  },
  pillRemove: {
    background: 'none',
    border: 'none',
    color: 'var(--wsb-primary-500, #6366F1)',
    cursor: 'pointer',
    fontSize: 14,
    lineHeight: 1,
    padding: 0,
  },
};

export default function ProductSearch({ value = [], onChange, label }) {
  const [query, setQuery] = useState('');
  const [results, setResults] = useState([]);
  const [loading, setLoading] = useState(false);
  const [open, setOpen] = useState(false);
  const [hoveredIndex, setHoveredIndex] = useState(-1);
  const [selectedProducts, setSelectedProducts] = useState([]);
  const debounceRef = useRef(null);
  const wrapperRef = useRef(null);

  // Close dropdown on outside click
  useEffect(() => {
    const handleClick = (e) => {
      if (wrapperRef.current && !wrapperRef.current.contains(e.target)) {
        setOpen(false);
      }
    };
    document.addEventListener('mousedown', handleClick);
    return () => document.removeEventListener('mousedown', handleClick);
  }, []);

  // Fetch product details for selected IDs on mount
  useEffect(() => {
    if (value.length === 0) {
      setSelectedProducts([]);
      return;
    }

    const fetchSelected = async () => {
      try {
        const data = await apiFetch(`products/search?ids=${value.join(',')}`);
        if (Array.isArray(data)) {
          setSelectedProducts(data);
        }
      } catch {
        // Keep existing selected products if fetch fails
        setSelectedProducts((prev) =>
          value.map((id) => prev.find((p) => p.id === id) || { id, name: `Product #${id}` })
        );
      }
    };

    fetchSelected();
  }, [value]);

  const searchProducts = useCallback(async (searchQuery) => {
    if (!searchQuery || searchQuery.length < 2) {
      setResults([]);
      setOpen(false);
      return;
    }

    setLoading(true);
    try {
      const data = await apiFetch(`products/search?q=${encodeURIComponent(searchQuery)}`);
      const filtered = (Array.isArray(data) ? data : []).filter(
        (p) => !value.includes(p.id)
      );
      setResults(filtered);
      setOpen(true);
    } catch {
      setResults([]);
    } finally {
      setLoading(false);
    }
  }, [value]);

  const handleInputChange = (e) => {
    const val = e.target.value;
    setQuery(val);

    if (debounceRef.current) {
      clearTimeout(debounceRef.current);
    }

    debounceRef.current = setTimeout(() => {
      searchProducts(val);
    }, 300);
  };

  const selectProduct = (product) => {
    const newValue = [...value, product.id];
    setSelectedProducts((prev) => [...prev, product]);
    onChange(newValue);
    setQuery('');
    setResults([]);
    setOpen(false);
  };

  const removeProduct = (productId) => {
    const newValue = value.filter((id) => id !== productId);
    setSelectedProducts((prev) => prev.filter((p) => p.id !== productId));
    onChange(newValue);
  };

  return (
    <div style={styles.wrapper} ref={wrapperRef}>
      {label && <span style={styles.label}>{label}</span>}

      {/* Selected products as pills */}
      {selectedProducts.length > 0 && (
        <div style={styles.pills}>
          {selectedProducts.map((product) => (
            <span key={product.id} style={styles.pill}>
              {product.name || `#${product.id}`}
              <button
                type="button"
                style={styles.pillRemove}
                onClick={() => removeProduct(product.id)}
                title="Remove"
              >
                &times;
              </button>
            </span>
          ))}
        </div>
      )}

      {/* Search input */}
      <div style={styles.inputWrapper}>
        <input
          type="text"
          style={styles.input}
          value={query}
          onChange={handleInputChange}
          onFocus={() => { if (results.length > 0) setOpen(true); }}
          placeholder="Search products by name or SKU..."
        />

        {/* Dropdown */}
        {open && (
          <div style={styles.dropdown}>
            {loading && (
              <div style={styles.loading}>Searching...</div>
            )}

            {!loading && results.length === 0 && query.length >= 2 && (
              <div style={styles.noResults}>No products found</div>
            )}

            {!loading && results.map((product, index) => (
              <div
                key={product.id}
                style={{
                  ...styles.dropdownItem,
                  ...(hoveredIndex === index ? styles.dropdownItemHover : {}),
                }}
                onClick={() => selectProduct(product)}
                onMouseEnter={() => setHoveredIndex(index)}
                onMouseLeave={() => setHoveredIndex(-1)}
              >
                {product.image ? (
                  <img
                    src={product.image}
                    alt=""
                    style={styles.productImage}
                  />
                ) : (
                  <div style={styles.productImage} />
                )}
                <div style={styles.productInfo}>
                  <div style={styles.productName}>{product.name}</div>
                  {product.price && (
                    <div style={styles.productPrice}>{product.price}</div>
                  )}
                </div>
              </div>
            ))}
          </div>
        )}
      </div>
    </div>
  );
}
