import { cn } from '../../utils/helpers';

export function Card({ children, className, ...props }) {
  return (
    <div
      className={cn(
        'rounded-2xl border border-gray-100 bg-white shadow-sm',
        className,
      )}
      {...props}
    >
      {children}
    </div>
  );
}

export function CardHeader({ children, title, subtitle, action, className }) {
  return (
    <div
      className={cn(
        'flex items-center justify-between border-b border-gray-100 px-6 py-4',
        className,
      )}
    >
      <div>
        {title && <h3 className="text-base font-semibold text-gray-800">{title}</h3>}
        {subtitle && <p className="mt-0.5 text-sm text-gray-400">{subtitle}</p>}
        {children}
      </div>
      {action && <div>{action}</div>}
    </div>
  );
}

export function CardBody({ children, className }) {
  return (
    <div className={cn('px-6 py-4', className)}>
      {children}
    </div>
  );
}
