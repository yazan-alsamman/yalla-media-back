import { RiArrowLeftSLine, RiArrowRightSLine } from 'react-icons/ri';
import { cn } from '../../utils/helpers';

export default function Pagination({ currentPage, lastPage, onPageChange }) {
  if (lastPage <= 1) return null;

  // Build page numbers with ellipsis
  const pages = [];
  const delta = 1; // pages around current

  for (let i = 1; i <= lastPage; i++) {
    if (
      i === 1 ||
      i === lastPage ||
      (i >= currentPage - delta && i <= currentPage + delta)
    ) {
      pages.push(i);
    } else if (pages[pages.length - 1] !== '...') {
      pages.push('...');
    }
  }

  return (
    <div className="flex items-center justify-between border-t border-gray-100 px-1 pt-4">
      <p className="text-xs text-gray-400">
        Page {currentPage} of {lastPage}
      </p>

      <div className="flex items-center gap-1">
        {/* Previous */}
        <button
          onClick={() => onPageChange(currentPage - 1)}
          disabled={currentPage <= 1}
          className={cn(
            'flex h-8 w-8 items-center justify-center rounded-lg text-sm transition',
            currentPage <= 1
              ? 'cursor-not-allowed text-gray-300'
              : 'text-gray-500 hover:bg-gray-100',
          )}
        >
          <RiArrowLeftSLine size={18} />
        </button>

        {/* Page numbers */}
        {pages.map((page, idx) =>
          page === '...' ? (
            <span key={`dots-${idx}`} className="px-1 text-xs text-gray-400">
              ...
            </span>
          ) : (
            <button
              key={page}
              onClick={() => onPageChange(page)}
              className={cn(
                'flex h-8 w-8 items-center justify-center rounded-lg text-sm font-medium transition',
                page === currentPage
                  ? 'bg-accent text-white shadow-sm'
                  : 'text-gray-600 hover:bg-gray-100',
              )}
            >
              {page}
            </button>
          ),
        )}

        {/* Next */}
        <button
          onClick={() => onPageChange(currentPage + 1)}
          disabled={currentPage >= lastPage}
          className={cn(
            'flex h-8 w-8 items-center justify-center rounded-lg text-sm transition',
            currentPage >= lastPage
              ? 'cursor-not-allowed text-gray-300'
              : 'text-gray-500 hover:bg-gray-100',
          )}
        >
          <RiArrowRightSLine size={18} />
        </button>
      </div>
    </div>
  );
}
