import { NavLink, useLocation } from 'react-router-dom';
import { motion, AnimatePresence } from 'framer-motion';
import {
  RiDashboardLine,
  RiUserLine,
  RiMegaphoneLine,
  RiWalletLine,
  RiReceiptLine,
  RiBarChartLine,
  RiSettingsLine,
  RiMenuFoldLine,
  RiMenuUnfoldLine,
  RiLogoutBoxRLine,
} from 'react-icons/ri';
import useAuthStore from '../../store/authStore';
import { cn, getInitials } from '../../utils/helpers';

const navItems = [
  { to: '/dashboard', icon: RiDashboardLine, label: 'Dashboard', roles: null },
  { to: '/dashboard/users', icon: RiUserLine, label: 'Users', roles: ['admin', 'super_admin'] },
  { to: '/dashboard/campaigns', icon: RiMegaphoneLine, label: 'Campaigns', roles: null },
  { to: '/dashboard/wallets', icon: RiWalletLine, label: 'Wallets', roles: ['admin', 'accountant'] },
  { to: '/dashboard/receipts', icon: RiReceiptLine, label: 'Receipts', roles: ['admin', 'accountant'] },
  { to: '/dashboard/reports', icon: RiBarChartLine, label: 'Reports', roles: ['admin', 'super_admin'] },
  { to: '/dashboard/settings', icon: RiSettingsLine, label: 'Settings', roles: ['admin'] },
];

export default function Sidebar({ collapsed, onToggle }) {
  const { user, hasRole, logout } = useAuthStore();
  const location = useLocation();

  const visibleItems = navItems.filter(
    (item) => !item.roles || item.roles.some((r) => hasRole(r)),
  );

  return (
    <motion.aside
      initial={false}
      animate={{ width: collapsed ? 72 : 260 }}
      transition={{ duration: 0.25, ease: 'easeInOut' }}
      className="fixed top-0 left-0 z-40 flex h-screen flex-col justify-between overflow-hidden"
      style={{
        background: 'linear-gradient(180deg, #0F1627 0%, #1B2444 100%)',
      }}
    >
      {/* ── Logo & Toggle ─────────────────────────────────── */}
      <div>
        <div className="flex items-center justify-between px-4 py-5">
          <div className="flex items-center gap-3 overflow-hidden">
            {/* Gold Y badge */}
            <div className="flex h-9 w-9 flex-shrink-0 items-center justify-center rounded-lg bg-gradient-to-br from-accent to-accent-dark text-sm font-bold text-navy-900 shadow-md">
              Y
            </div>
            <AnimatePresence>
              {!collapsed && (
                <motion.span
                  initial={{ opacity: 0, x: -8 }}
                  animate={{ opacity: 1, x: 0 }}
                  exit={{ opacity: 0, x: -8 }}
                  transition={{ duration: 0.2 }}
                  className="whitespace-nowrap text-lg font-semibold tracking-wide text-white"
                >
                  Yalla Media
                </motion.span>
              )}
            </AnimatePresence>
          </div>

          <button
            onClick={onToggle}
            className="flex-shrink-0 rounded-md p-1.5 text-gray-400 transition hover:bg-white/10 hover:text-white"
            aria-label={collapsed ? 'Expand sidebar' : 'Collapse sidebar'}
          >
            {collapsed ? (
              <RiMenuUnfoldLine size={20} />
            ) : (
              <RiMenuFoldLine size={20} />
            )}
          </button>
        </div>

        {/* ── Divider ── */}
        <div className="mx-4 border-t border-white/10" />

        {/* ── Navigation ──────────────────────────────────── */}
        <nav className="mt-4 flex flex-col gap-1 px-3">
          {visibleItems.map((item) => {
            const Icon = item.icon;
            const isActive =
              item.to === '/dashboard'
                ? location.pathname === '/dashboard'
                : location.pathname.startsWith(item.to);

            return (
              <NavLink
                key={item.to}
                to={item.to}
                className={() =>
                  cn(
                    'group relative flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium transition-all duration-200',
                    isActive
                      ? 'bg-accent/10 text-accent'
                      : 'text-gray-400 hover:bg-white/5 hover:text-white',
                  )
                }
              >
                {/* Active indicator bar */}
                {isActive && (
                  <motion.div
                    layoutId="sidebar-active"
                    className="absolute left-0 top-1/2 h-6 w-[3px] -translate-y-1/2 rounded-r-full bg-accent"
                    transition={{ type: 'spring', stiffness: 380, damping: 30 }}
                  />
                )}

                <Icon
                  size={20}
                  className={cn(
                    'flex-shrink-0 transition-colors',
                    isActive ? 'text-accent' : 'text-gray-400 group-hover:text-white',
                  )}
                />

                <AnimatePresence>
                  {!collapsed && (
                    <motion.span
                      initial={{ opacity: 0, x: -6 }}
                      animate={{ opacity: 1, x: 0 }}
                      exit={{ opacity: 0, x: -6 }}
                      transition={{ duration: 0.15 }}
                      className="whitespace-nowrap"
                    >
                      {item.label}
                    </motion.span>
                  )}
                </AnimatePresence>
              </NavLink>
            );
          })}
        </nav>
      </div>

      {/* ── User Section ──────────────────────────────────── */}
      <div className="border-t border-white/10 px-3 py-4">
        <div className="flex items-center gap-3 overflow-hidden">
          {/* Avatar initials */}
          <div className="flex h-9 w-9 flex-shrink-0 items-center justify-center rounded-full bg-gradient-to-br from-accent to-accent-dark text-xs font-bold text-navy-900">
            {getInitials(user?.name)}
          </div>

          <AnimatePresence>
            {!collapsed && (
              <motion.div
                initial={{ opacity: 0, x: -8 }}
                animate={{ opacity: 1, x: 0 }}
                exit={{ opacity: 0, x: -8 }}
                transition={{ duration: 0.2 }}
                className="flex flex-1 flex-col overflow-hidden"
              >
                <span className="truncate text-sm font-medium text-white">
                  {user?.name ?? 'User'}
                </span>
                <span className="truncate text-xs capitalize text-gray-400">
                  {user?.role?.replace('_', ' ') ?? 'member'}
                </span>
              </motion.div>
            )}
          </AnimatePresence>

          <AnimatePresence>
            {!collapsed && (
              <motion.button
                initial={{ opacity: 0 }}
                animate={{ opacity: 1 }}
                exit={{ opacity: 0 }}
                onClick={logout}
                className="flex-shrink-0 rounded-md p-1.5 text-gray-400 transition hover:bg-white/10 hover:text-red-400"
                aria-label="Logout"
              >
                <RiLogoutBoxRLine size={18} />
              </motion.button>
            )}
          </AnimatePresence>
        </div>
      </div>
    </motion.aside>
  );
}
