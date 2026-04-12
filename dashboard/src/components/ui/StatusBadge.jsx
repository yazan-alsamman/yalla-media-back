import { cn } from '../../utils/helpers';

const statusMap = {
  active: {
    label: 'Active',
    classes: 'bg-emerald-50 text-emerald-600 ring-emerald-200',
  },
  pending_approval: {
    label: 'Pending Approval',
    classes: 'bg-amber-50 text-amber-600 ring-amber-200',
  },
  paused: {
    label: 'Paused',
    classes: 'bg-orange-50 text-orange-600 ring-orange-200',
  },
  completed: {
    label: 'Completed',
    classes: 'bg-blue-50 text-blue-600 ring-blue-200',
  },
  rejected: {
    label: 'Rejected',
    classes: 'bg-red-50 text-red-600 ring-red-200',
  },
  draft: {
    label: 'Draft',
    classes: 'bg-gray-50 text-gray-500 ring-gray-200',
  },
};

export default function StatusBadge({ status, className }) {
  const key = (status || '').toLowerCase();
  const config = statusMap[key] || {
    label: status || 'Unknown',
    classes: 'bg-gray-50 text-gray-500 ring-gray-200',
  };

  return (
    <span
      className={cn(
        'inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium ring-1 ring-inset',
        config.classes,
        className,
      )}
    >
      <span
        className={cn(
          'mr-1.5 h-1.5 w-1.5 rounded-full',
          key === 'active' && 'bg-emerald-500',
          key === 'pending_approval' && 'bg-amber-500',
          key === 'paused' && 'bg-orange-500',
          key === 'completed' && 'bg-blue-500',
          key === 'rejected' && 'bg-red-500',
          key === 'draft' && 'bg-gray-400',
          !statusMap[key] && 'bg-gray-400',
        )}
      />
      {config.label}
    </span>
  );
}
