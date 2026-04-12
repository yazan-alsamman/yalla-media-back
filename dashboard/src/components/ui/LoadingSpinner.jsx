import { cn } from '../../utils/helpers';

function Spinner({ size = 24, className }) {
  return (
    <svg
      className={cn('animate-spin text-accent', className)}
      width={size}
      height={size}
      viewBox="0 0 24 24"
      fill="none"
    >
      <circle
        className="opacity-25"
        cx="12"
        cy="12"
        r="10"
        stroke="currentColor"
        strokeWidth="4"
      />
      <path
        className="opacity-75"
        fill="currentColor"
        d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"
      />
    </svg>
  );
}

/** Full-page centered spinner */
export function PageSpinner() {
  return (
    <div className="flex min-h-[50vh] items-center justify-center">
      <div className="flex flex-col items-center gap-3">
        <Spinner size={36} />
        <p className="text-sm text-gray-400">Loading...</p>
      </div>
    </div>
  );
}

/** Inline spinner for buttons / sections */
export function InlineSpinner({ size = 20, className }) {
  return <Spinner size={size} className={className} />;
}

export default Spinner;
