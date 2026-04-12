import api from './client';

// ═══════════════════════════════════════════
//  Auth
// ═══════════════════════════════════════════
export const auth = {
  login: (credentials) => api.post('/auth/login', credentials),
  logout: () => api.post('/auth/logout'),
  getMe: () => api.get('/auth/me'),
};

// ═══════════════════════════════════════════
//  Admin Dashboard
// ═══════════════════════════════════════════
export const dashboard = {
  getDashboard: (params) => api.get('/admin/dashboard', { params }),
};

// ═══════════════════════════════════════════
//  Users
// ═══════════════════════════════════════════
export const users = {
  getUsers: (params) => api.get('/admin/users', { params }),
  getUser: (id) => api.get(`/admin/users/${id}`),
  createUser: (data) => api.post('/admin/users', data),
  updateUser: (id, data) => api.put(`/admin/users/${id}`, data),
  deleteUser: (id) => api.delete(`/admin/users/${id}`),
};

// ═══════════════════════════════════════════
//  Campaigns
// ═══════════════════════════════════════════
export const campaigns = {
  getCampaigns: (params) => api.get('/employee/campaigns', { params }),
  getPendingCampaigns: (params) => api.get('/employee/campaigns/pending', { params }),
  getCampaign: (id) => api.get(`/employee/campaigns/${id}`),
  approveCampaign: (id, data) => api.post(`/employee/campaigns/${id}/approve`, data),
  rejectCampaign: (id, data) => api.post(`/employee/campaigns/${id}/reject`, data),
  pauseCampaign: (id) => api.post(`/employee/campaigns/${id}/pause`),
  resumeCampaign: (id) => api.post(`/employee/campaigns/${id}/resume`),
  setMetaLink: (id, data) => api.post(`/employee/campaigns/${id}/set-link`, data),
  syncCampaign: (id) => api.post(`/employee/campaigns/${id}/sync`),
};

// ═══════════════════════════════════════════
//  Wallets
// ═══════════════════════════════════════════
export const wallets = {
  getWallets: (params) => api.get('/accountant/wallets', { params }),
  getTransactions: (params) => api.get('/accountant/transactions', { params }),
  getProfits: (params) => api.get('/accountant/profits', { params }),
  topUpWallet: (data) => api.post('/admin/wallets/top-up', data),
};

// ═══════════════════════════════════════════
//  Receipts
// ═══════════════════════════════════════════
export const receipts = {
  getReceipts: (params) => api.get('/admin/receipts', { params }),
  getPendingReceipts: (params) => api.get('/admin/receipts/pending', { params }),
  approveReceipt: (id, data) => api.post(`/admin/receipts/${id}/approve`, data),
  rejectReceipt: (id, data) => api.post(`/admin/receipts/${id}/reject`, data),
  // Accountant-specific
  getAccountantReceipts: (params) => api.get('/accountant/receipts', { params }),
  createReceipt: (data) => api.post('/accountant/receipts', data),
};

// ═══════════════════════════════════════════
//  Reports
// ═══════════════════════════════════════════
export const reports = {
  // Dashboard widgets
  getWidgets: () => api.get('/admin/reports/widgets'),

  // Full reports
  getFinancialReport: (params) => api.get('/admin/reports/financial', { params }),
  getCampaignReport: (params) => api.get('/admin/reports/campaigns', { params }),
  getCustomerReport: (params) => api.get('/admin/reports/customers', { params }),
  getEmployeeReport: (params) => api.get('/admin/reports/employees', { params }),
  getEmployeeLogs: (userId) => api.get(`/admin/reports/employees/${userId}/logs`),
  getAccountantReport: (params) => api.get('/admin/reports/accountant', { params }),

  // Legacy
  getDormantAccounts: (params) => api.get('/admin/reports/dormant-accounts', { params }),
  getZeroBalance: (params) => api.get('/admin/reports/zero-balance', { params }),
  getEmployeeActivity: (params) => api.get('/admin/reports/employee-activity', { params }),

  // Export — uses blob download to include auth token
  exportReport: async (params) => {
    const token = localStorage.getItem('auth_token');
    const query = new URLSearchParams(params).toString();
    const res = await fetch(`/api/admin/reports/export?${query}`, {
      headers: { Authorization: `Bearer ${token}`, Accept: '*/*' },
    });
    if (!res.ok) throw new Error('Export failed');
    const blob = await res.blob();
    const disposition = res.headers.get('Content-Disposition') || '';
    const match = disposition.match(/filename="?([^"]+)"?/);
    const filename = match ? match[1] : `${params.type}_report.${params.format === 'excel' ? 'csv' : 'csv'}`;
    const url = URL.createObjectURL(blob);
    const a = document.createElement('a');
    a.href = url;
    a.download = filename;
    document.body.appendChild(a);
    a.click();
    a.remove();
    URL.revokeObjectURL(url);
  },
};

// ═══════════════════════════════════════════
//  Settings
// ═══════════════════════════════════════════
export const settings = {
  getSettings: () => api.get('/admin/settings'),
  updateSettings: (data) => api.put('/admin/settings', data),
  getCampaignTypes: () => api.get('/campaign-types'),
  updateCampaignType: (id, data) => api.put(`/admin/campaign-types/${id}`, data),
};
