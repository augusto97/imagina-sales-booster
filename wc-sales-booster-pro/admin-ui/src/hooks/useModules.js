import { useState, useEffect, useCallback } from 'react';
import { apiFetch } from '../utils/api';
import { MODULES } from '../utils/constants';

/**
 * Custom hook for managing modules state.
 * Fetches module configs from the API and merges with the static module catalog.
 */
export function useModules() {
  const [modules, setModules] = useState([]);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState(null);

  const fetchModules = useCallback(async () => {
    setLoading(true);
    setError(null);

    try {
      const apiModules = await apiFetch('modules');

      // Merge API data with static module catalog
      const merged = MODULES.map((staticMod) => {
        const apiData = apiModules?.find?.((m) => m.id === staticMod.id) || {};
        return {
          ...staticMod,
          enabled: apiData.enabled ?? false,
          status: apiData.status ?? 'inactive',
          config: apiData.config ?? {},
          impressions: apiData.impressions ?? 0,
        };
      });

      setModules(merged);
    } catch (err) {
      // If API not available, use static data with defaults
      setModules(
        MODULES.map((m) => ({
          ...m,
          enabled: false,
          status: 'inactive',
          config: {},
          impressions: 0,
        }))
      );
      setError(err);
    } finally {
      setLoading(false);
    }
  }, []);

  useEffect(() => {
    fetchModules();
  }, [fetchModules]);

  const toggleModule = useCallback(async (id, enabled) => {
    // Optimistic update
    setModules((prev) =>
      prev.map((m) =>
        m.id === id
          ? { ...m, enabled, status: enabled ? 'active' : 'inactive' }
          : m
      )
    );

    try {
      await apiFetch(`modules/${id}`, {
        method: 'PUT',
        body: { enabled },
      });
    } catch (err) {
      // Rollback on failure
      setModules((prev) =>
        prev.map((m) =>
          m.id === id
            ? { ...m, enabled: !enabled, status: !enabled ? 'active' : 'inactive' }
            : m
        )
      );
      throw err;
    }
  }, []);

  return { modules, loading, error, refetch: fetchModules, toggleModule };
}

export default useModules;
