import { cn } from '../../utils/helpers';

const variantStyles = {
  success: 'bg-emerald-50 text-emerald-600 ring-emerald-200',
  warning: 'bg-amber-50 text-amber-600 ring-amber-200',
  danger: 'bg-red-50 text-red-600 ring-red-200',
  info: 'bg-blue-50 text-blue-600 ring-blue-200',
  default: 'bg-gray-50 text-gray-600 ring-gray-200',
  accent: 'bg-amber-50 text-accent-dark ring-accent/30',
};

export default function Badge({ children, variant = 'default', className }) {
  return (
    <span
      className={cn(
        'inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium ring-1 ring-inset',
        variantStyles[variant],
        className,
      )}
    >
      {children}
    </span>
  );
}
