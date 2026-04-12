import { RiInboxLine } from 'react-icons/ri';
import { cn } from '../../utils/helpers';
import Button from './Button';

export default function EmptyState({
  icon: Icon = RiInboxLine,
  title = 'No data found',
  subtitle,
  actionLabel,
  onAction,
  className,
}) {
  return (
    <div
      className={cn(
        'flex flex-col items-center justify-center py-16 text-center',
        className,
      )}
    >
      <div className="mb-4 flex h-16 w-16 items-center justify-center rounded-2xl bg-gray-100 text-gray-400">
        <Icon size={32} />
      </div>
      <h3 className="text-base font-semibold text-gray-700">{title}</h3>
      {subtitle && (
        <p className="mt-1 max-w-sm text-sm text-gray-400">{subtitle}</p>
      )}
      {actionLabel && onAction && (
        <Button onClick={onAction} className="mt-5" size="sm">
          {actionLabel}
        </Button>
      )}
    </div>
  );
}
