import { useState, useEffect, useCallback, useRef } from 'react';
import { apiFetch } from '../utils/api';

/**
 * Custom hook for fetching data from the WP REST API.
 *
 * @param {string} endpoint - REST API endpoint (relative to wsb/v1/).
 * @param {object} [options] - Optional fetch options.
 * @returns {{ data: any, loading: boolean, error: Error|null, refetch: function }}
 */
export function useApi(endpoint, options = {}) {
  const [data, setData] = useState(null);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState(null);
  const optionsRef = useRef(options);
  optionsRef.current = options;

  const fetchData = useCallback(async () => {
    if (!endpoint) {
      setLoading(false);
      return;
    }

    setLoading(true);
    setError(null);

    try {
      const result = await apiFetch(endpoint, optionsRef.current);
      setData(result);
    } catch (err) {
      setError(err);
    } finally {
      setLoading(false);
    }
  }, [endpoint]);

  useEffect(() => {
    fetchData();
  }, [fetchData]);

  return { data, loading, error, refetch: fetchData };
}

export default useApi;
