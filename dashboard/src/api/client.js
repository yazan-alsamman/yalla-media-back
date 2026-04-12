import axios from 'axios';

const api = axios.create({
  baseURL: '/api',
  headers: {
    'Content-Type': 'application/json',
    Accept: 'application/json',
  },
});

// ── Request: attach Bearer token ──
api.interceptors.request.use(
  (config) => {
    const token = localStorage.getItem('auth_token');
    if (token) {
      config.headers.Authorization = `Bearer ${token}`;
    }
    return config;
  },
  (error) => Promise.reject(error),
);

// ── Response: unwrap {status, message, data} & handle 401 ──
api.interceptors.response.use(
  (response) => {
    const body = response.data;
    // If the backend wraps in {status, data}, unwrap it
    // But keep pagination info when present
    if (body && typeof body === 'object' && 'data' in body) {
      if ('pagination' in body) {
        return { data: body.data, pagination: body.pagination };
      }
      return body.data;
    }
    return body;
  },
  (error) => {
    if (error.response) {
      const { status, data } = error.response;

      // Unauthorized — clear auth and redirect to login
      if (status === 401) {
        localStorage.removeItem('auth_token');
        // Avoid redirect loop if already on login
        if (!window.location.pathname.includes('/login')) {
          window.location.href = '/login';
        }
      }

      // Throw a friendlier error with the backend message
      const message =
        data?.message || data?.error || `Request failed (${status})`;
      const err = new Error(message);
      err.status = status;
      err.errors = data?.errors || null; // validation errors
      return Promise.reject(err);
    }

    // Network / timeout errors
    if (error.request) {
      return Promise.reject(new Error('Network error — please check your connection.'));
    }

    return Promise.reject(error);
  },
);

export default api;
