function getCsrfToken() {
    const meta = document.querySelector('meta[name="csrf-token"]');
    return meta ? meta.getAttribute('content') : '';
}

/**
 * Wrapper around Fetch API for JSON requests with CSRF and consistent error handling.
 */
export async function apiRequest(url, options = {}) {
    const method = (options.method || 'GET').toUpperCase();
    const headers = {
        Accept: 'application/json',
        'X-Requested-With': 'XMLHttpRequest',
        ...(options.headers || {}),
    };

    if (method !== 'GET' && method !== 'HEAD') {
        headers['X-CSRF-TOKEN'] = getCsrfToken();
    }

    let body = options.body;
    if (body !== undefined && typeof body === 'object' && !(body instanceof FormData)) {
        headers['Content-Type'] = 'application/json';
        body = JSON.stringify(body);
    }

    const response = await fetch(url, {
        ...options,
        method,
        headers,
        body,
        credentials: 'same-origin',
    });

    const payload = await response.json().catch(() => null);

    if (!response.ok) {
        const error = new Error(payload?.error?.message || payload?.message || 'Request failed.');
        error.status = response.status;
        error.code = payload?.error?.code || 'HTTP_ERROR';
        throw error;
    }

    return payload;
}
