import { create } from 'zustand';
import { auth } from '../api/endpoints';

const useAuthStore = create((set, get) => ({
  // ── State ──
  user: null,
  token: localStorage.getItem('auth_token') || null,
  permissions: [],
  isAuthenticated: !!localStorage.getItem('auth_token'),
  isLoading: false,
  error: null,

  // ── Actions ──

  login: async (email, password) => {
    set({ isLoading: true, error: null });
    try {
      const data = await auth.login({ email, password });
      const token = data.token || data.access_token;
      localStorage.setItem('auth_token', token);
      set({
        token,
        user: data.user || null,
        permissions: data.user?.permissions || data.permissions || [],
        isAuthenticated: true,
        isLoading: false,
      });
      return data;
    } catch (err) {
      set({ isLoading: false, error: err.message });
      throw err;
    }
  },

  logout: async () => {
    try {
      await auth.logout();
    } catch {
      // Ignore — we clear local state regardless
    } finally {
      localStorage.removeItem('auth_token');
      set({
        user: null,
        token: null,
        permissions: [],
        isAuthenticated: false,
        error: null,
      });
    }
  },

  checkAuth: async () => {
    const token = localStorage.getItem('auth_token');
    if (!token) {
      set({ isAuthenticated: false, user: null, token: null, permissions: [] });
      return false;
    }
    set({ isLoading: true });
    try {
      const data = await auth.getMe();
      set({
        user: data,
        permissions: data.permissions || [],
        isAuthenticated: true,
        isLoading: false,
        token,
      });
      return true;
    } catch {
      localStorage.removeItem('auth_token');
      set({
        user: null,
        token: null,
        permissions: [],
        isAuthenticated: false,
        isLoading: false,
      });
      return false;
    }
  },

  // ── Helpers ──

  hasRole: (role) => {
    const { user } = get();
    if (!user) return false;
    // Support both user.role (string) and user.roles (array)
    if (Array.isArray(user.roles)) return user.roles.includes(role);
    if (Array.isArray(role)) return role.includes(user.role);
    return user.role === role;
  },

  hasPermission: (perm) => {
    const { permissions, user } = get();
    // Admin role bypasses all permission checks
    const role = user?.role || (user?.roles?.[0]);
    if (role === 'admin') return true;
    return permissions.includes(perm);
  },

  clearError: () => set({ error: null }),
}));

export default useAuthStore;
