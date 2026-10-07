/**
 * Fetch wrapper for WP REST API.
 * Reads base URL and nonce from window.wsbAdmin (localized by PHP).
 */
export async function apiFetch(endpoint, options = {}) {
  const { restUrl = '/wp-json/wsb/v1/', nonce = '' } = window.wsbAdmin || {};

  // With plain permalinks the REST base is "…/index.php?rest_route=/wsb/v1/",
  // so an endpoint's own query string must be joined with "&", not a
  // second "?" (which made every request with parameters fail).
  let path = endpoint.replace(/^\//, '');
  const base = restUrl.replace(/\/$/, '');
  if (base.includes('?') && path.includes('?')) {
    path = path.replace('?', '&');
  }
  const url = `${base}/${path}`;

  const headers = {
    'X-WP-Nonce': nonce,
    ...options.headers,
  };

  if (options.body && typeof options.body === 'object' && !(options.body instanceof FormData)) {
    headers['Content-Type'] = 'application/json';
    options.body = JSON.stringify(options.body);
  }

  const response = await fetch(url, {
    ...options,
    headers,
    credentials: 'same-origin',
  });

  if (!response.ok) {
    const errorData = await response.json().catch(() => ({}));
    const error = new Error(errorData.message || `API error: ${response.status}`);
    error.status = response.status;
    error.data = errorData;
    throw error;
  }

  if (response.status === 204) {
    return null;
  }

  return response.json();
}

export default apiFetch;
