import { useState, useEffect } from 'react';
import { Outlet, Navigate, useLocation } from 'react-router-dom';
import { motion } from 'framer-motion';
import Sidebar from './Sidebar';
import Header from './Header';
import useAuthStore from '../../store/authStore';

const pageTitles = {
  '/dashboard': 'Dashboard',
  '/dashboard/users': 'Users',
  '/dashboard/campaigns': 'Campaigns',
  '/dashboard/wallets': 'Wallets',
  '/dashboard/receipts': 'Receipts',
  '/dashboard/reports': 'Reports',
  '/dashboard/settings': 'Settings',
};

export default function DashboardLayout() {
  const { isAuthenticated } = useAuthStore();
  const location = useLocation();
  const [collapsed, setCollapsed] = useState(false);

  // Auto-collapse on mobile
  useEffect(() => {
    const mq = window.matchMedia('(max-width: 768px)');
    const handler = (e) => setCollapsed(e.matches);
    handler(mq);
    mq.addEventListener('change', handler);
    return () => mq.removeEventListener('change', handler);
  }, []);

  if (!isAuthenticated) {
    return <Navigate to="/login" replace />;
  }

  // Derive page title from path
  const pathBase = '/' + location.pathname.split('/').slice(1, 3).join('/');
  const title = pageTitles[pathBase] || 'Dashboard';
  const breadcrumb = pathBase !== '/dashboard' ? `Dashboard / ${title}` : null;

  return (
    <div className="flex min-h-screen bg-[#F8F9FE]">
      <Sidebar collapsed={collapsed} onToggle={() => setCollapsed((v) => !v)} />

      {/* Content wrapper offset by sidebar width */}
      <motion.div
        initial={false}
        animate={{ marginLeft: collapsed ? 72 : 260 }}
        transition={{ duration: 0.25, ease: 'easeInOut' }}
        className="flex flex-1 flex-col"
      >
        <Header title={title} breadcrumb={breadcrumb} />

        <main className="flex-1 p-6">
          <motion.div
            key={location.pathname}
            initial={{ opacity: 0, y: 8 }}
            animate={{ opacity: 1, y: 0 }}
            transition={{ duration: 0.25 }}
          >
            <Outlet />
          </motion.div>
        </main>
      </motion.div>

      {/* Mobile overlay */}
      {!collapsed && (
        <div
          className="fixed inset-0 z-30 bg-black/30 md:hidden"
          onClick={() => setCollapsed(true)}
        />
      )}
    </div>
  );
}
