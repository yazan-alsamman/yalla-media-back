import { clsx } from 'clsx';
import { twMerge } from 'tailwind-merge';
import dayjs from 'dayjs';
import relativeTime from 'dayjs/plugin/relativeTime';

dayjs.extend(relativeTime);

// ── Class Name Utility (clsx + tailwind-merge) ──
export function cn(...inputs) {
  return twMerge(clsx(inputs));
}

// ── Money ──
export function formatMoney(amount) {
  if (amount == null || isNaN(amount)) return '$0.00';
  return new Intl.NumberFormat('en-US', {
    style: 'currency',
    currency: 'USD',
    minimumFractionDigits: 2,
    maximumFractionDigits: 2,
  }).format(amount);
}

// ── Dates ──
export function formatDate(date) {
  if (!date) return '—';
  return dayjs(date).format('MMM D, YYYY');
}

export function formatDateTime(date) {
  if (!date) return '—';
  return dayjs(date).format('MMM D, YYYY h:mm A');
}

export function timeAgo(date) {
  if (!date) return '—';
  const d = dayjs(date);
  const diffMin = dayjs().diff(d, 'minute');

  if (diffMin < 1) return 'just now';
  if (diffMin < 60) return `${diffMin}m ago`;

  const diffHrs = dayjs().diff(d, 'hour');
  if (diffHrs < 24) return `${diffHrs}h ago`;

  const diffDays = dayjs().diff(d, 'day');
  if (diffDays < 30) return `${diffDays}d ago`;

  const diffMonths = dayjs().diff(d, 'month');
  if (diffMonths < 12) return `${diffMonths}mo ago`;

  return `${dayjs().diff(d, 'year')}y ago`;
}

// ── Campaign Status Colors ──
export function getStatusColor(status) {
  const map = {
    active:    'bg-emerald-100 text-emerald-700',
    running:   'bg-emerald-100 text-emerald-700',
    approved:  'bg-emerald-100 text-emerald-700',
    pending:   'bg-amber-100 text-amber-700',
    review:    'bg-amber-100 text-amber-700',
    paused:    'bg-blue-100 text-blue-700',
    rejected:  'bg-red-100 text-red-700',
    failed:    'bg-red-100 text-red-700',
    stopped:   'bg-gray-100 text-gray-600',
    completed: 'bg-purple-100 text-purple-700',
    draft:     'bg-gray-100 text-gray-500',
  };
  const key = (status || '').toLowerCase();
  return map[key] || 'bg-gray-100 text-gray-600';
}

// ── Role Badge Colors ──
export function getRoleBadgeColor(role) {
  const map = {
    admin:      'bg-navy-800 text-white',
    employee:   'bg-blue-100 text-blue-700',
    accountant: 'bg-teal-100 text-teal-700',
    user:       'bg-gray-100 text-gray-600',
    client:     'bg-violet-100 text-violet-700',
    manager:    'bg-indigo-100 text-indigo-700',
  };
  const key = (role || '').toLowerCase();
  return map[key] || 'bg-gray-100 text-gray-600';
}

// ── Preserved Utilities ──
export function getInitials(name) {
  if (!name) return '?';
  return name
    .split(' ')
    .map((w) => w[0])
    .join('')
    .toUpperCase()
    .slice(0, 2);
}

export function formatNumber(num) {
  if (num == null) return '0';
  if (num >= 1_000_000) return (num / 1_000_000).toFixed(1).replace(/\.0$/, '') + 'M';
  if (num >= 1_000) return (num / 1_000).toFixed(1).replace(/\.0$/, '') + 'K';
  return num.toLocaleString();
}

export function formatCurrency(amount, currency = 'USD') {
  return new Intl.NumberFormat('en-US', { style: 'currency', currency }).format(amount ?? 0);
}
