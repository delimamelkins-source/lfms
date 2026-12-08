/**
 * LFMS RESTful API Client (Frontend Communication Layer)
 * Every user action communicates exclusively with the PHP backend via fetch().
 */

const API_BASE = new URL('../api', window.location.href).href.replace(/\/$/, '');

const AuthStore = {
  getToken() {
    return localStorage.getItem('lfms_token');
  },
  getUser() {
    try {
      const raw = localStorage.getItem('lfms_user');
      return raw ? JSON.parse(raw) : null;
    } catch {
      return null;
    }
  },
  setSession(token, user) {
    localStorage.setItem('lfms_token', token);
    localStorage.setItem('lfms_user', JSON.stringify(user));
  },
  clear() {
    localStorage.removeItem('lfms_token');
    localStorage.removeItem('lfms_user');
  }
};

/**
 * Performs an HTTP request to the LFMS REST API and returns parsed JSON.
 * Throws an Error enriched with `status` and `details` when HTTP status >= 400.
 */
async function apiRequest(endpoint, { method = 'GET', body = null, auth = true } = {}) {
  const headers = {
    'Accept': 'application/json'
  };

  if (body !== null) {
    headers['Content-Type'] = 'application/json';
  }

  if (auth) {
    const token = AuthStore.getToken();
    if (token) {
      headers['Authorization'] = `Bearer ${token}`;
    }
  }

  const response = await fetch(`${API_BASE}${endpoint}`, {
    method,
    headers,
    body: body !== null ? JSON.stringify(body) : null
  });

  let payload = {};
  const text = await response.text();
  if (text) {
    try {
      payload = JSON.parse(text);
    } catch {
      payload = { error: 'Unexpected non-JSON server response' };
    }
  }

  if (!response.ok) {
    if (response.status === 401 && auth && !endpoint.startsWith('/auth/login')) {
      AuthStore.clear();
      window.location.href = 'index.html?expired=1';
    }
    const err = new Error(payload.error || `Request failed with status ${response.status}`);
    err.status = response.status;
    err.details = payload.details || null;
    throw err;
  }

  return payload;
}

/**
 * Formats an API error (including 422 field validation details) into readable text.
 */
function formatApiError(err) {
  if (err && err.details && typeof err.details === 'object') {
    const msgs = Object.values(err.details);
    if (msgs.length > 0) {
      return `${err.message}: ${msgs.join(' • ')}`;
    }
  }
  return err?.message || 'An unexpected error occurred';
}

/**
 * Displays a non-blocking toast notification.
 */
function showToast(message, type = 'info') {
  let container = document.getElementById('toastContainer');
  if (!container) {
    container = document.createElement('div');
    container.id = 'toastContainer';
    container.className = 'toast-container';
    document.body.appendChild(container);
  }
  const el = document.createElement('div');
  el.className = `toast ${type}`;
  el.textContent = message;
  container.appendChild(el);
  setTimeout(() => el.remove(), 3800);
}

/**
 * Escapes HTML special characters to prevent XSS when rendering user content.
 */
function escapeHtml(value) {
  return String(value ?? '')
    .replace(/&/g, '&amp;')
    .replace(/</g, '&lt;')
    .replace(/>/g, '&gt;')
    .replace(/"/g, '&quot;')
    .replace(/'/g, '&#39;');
}
