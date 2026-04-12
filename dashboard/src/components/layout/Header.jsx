import { useState, useRef, useEffect } from 'react';
import { RiNotification3Line, RiArrowDownSLine, RiLogoutBoxRLine, RiUserLine } from 'react-icons/ri';
import { motion, AnimatePresence } from 'framer-motion';
import useAuthStore from '../../store/authStore';
import { cn, getInitials } from '../../utils/helpers';

export default function Header({ title, breadcrumb }) {
  const { user, logout } = useAuthStore();
  const [dropdownOpen, setDropdownOpen] = useState(false);
  const dropdownRef = useRef(null);

  // Close dropdown on outside click
  useEffect(() => {
    function handleClick(e) {
      if (dropdownRef.current && !dropdownRef.current.contains(e.target)) {
        setDropdownOpen(false);
      }
    }
    document.addEventListener('mousedown', handleClick);
    return () => document.removeEventListener('mousedown', handleClick);
  }, []);

  return (
    <header className="sticky top-0 z-30 flex items-center justify-between border-b border-gray-100 bg-white px-6 py-4 shadow-sm">
      {/* ── Left: Title & Breadcrumb ── */}
      <div>
        {breadcrumb && (
          <p className="mb-0.5 text-xs font-medium text-gray-400">{breadcrumb}</p>
        )}
        <h1 className="text-xl font-semibold text-gray-800">{title || 'Dashboard'}</h1>
      </div>

      {/* ── Right: Notification & User ── */}
      <div className="flex items-center gap-4">
        {/* Notification bell */}
        <button
          className="relative rounded-lg p-2 text-gray-500 transition hover:bg-gray-100 hover:text-gray-700"
          aria-label="Notifications"
        >
          <RiNotification3Line size={20} />
          {/* Unread dot */}
          <span className="absolute right-1.5 top-1.5 h-2 w-2 rounded-full bg-accent ring-2 ring-white" />
        </button>

        {/* User dropdown */}
        <div ref={dropdownRef} className="relative">
          <button
            onClick={() => setDropdownOpen((v) => !v)}
            className={cn(
              'flex items-center gap-2.5 rounded-xl px-3 py-1.5 transition',
              dropdownOpen ? 'bg-gray-100' : 'hover:bg-gray-50',
            )}
          >
            <div className="flex h-8 w-8 items-center justify-center rounded-full bg-gradient-to-br from-accent to-accent-dark text-xs font-bold text-navy-900">
              {getInitials(user?.name)}
            </div>
            <div className="hidden text-left sm:block">
              <p className="text-sm font-medium text-gray-700">{user?.name ?? 'User'}</p>
              <p className="text-xs capitalize text-gray-400">
                {user?.role?.replace('_', ' ') ?? 'member'}
              </p>
            </div>
            <RiArrowDownSLine
              size={16}
              className={cn(
                'text-gray-400 transition-transform duration-200',
                dropdownOpen && 'rotate-180',
              )}
            />
          </button>

          <AnimatePresence>
            {dropdownOpen && (
              <motion.div
                initial={{ opacity: 0, y: 6, scale: 0.97 }}
                animate={{ opacity: 1, y: 0, scale: 1 }}
                exit={{ opacity: 0, y: 6, scale: 0.97 }}
                transition={{ duration: 0.15 }}
                className="absolute right-0 mt-2 w-52 overflow-hidden rounded-xl border border-gray-100 bg-white shadow-lg"
              >
                <div className="border-b border-gray-100 px-4 py-3">
                  <p className="text-sm font-medium text-gray-700">{user?.name}</p>
                  <p className="text-xs text-gray-400">{user?.email}</p>
                </div>
                <div className="py-1">
                  <button
                    onClick={() => setDropdownOpen(false)}
                    className="flex w-full items-center gap-2.5 px-4 py-2 text-sm text-gray-600 transition hover:bg-gray-50"
                  >
                    <RiUserLine size={16} />
                    Profile
                  </button>
                  <button
                    onClick={() => {
                      setDropdownOpen(false);
                      logout();
                    }}
                    className="flex w-full items-center gap-2.5 px-4 py-2 text-sm text-red-500 transition hover:bg-red-50"
                  >
                    <RiLogoutBoxRLine size={16} />
                    Logout
                  </button>
                </div>
              </motion.div>
            )}
          </AnimatePresence>
        </div>
      </div>
    </header>
  );
}
