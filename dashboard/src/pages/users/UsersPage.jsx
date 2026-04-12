import { useState, useCallback } from 'react';
import { useQuery, useMutation, useQueryClient } from '@tanstack/react-query';
import { useSearchParams } from 'react-router-dom';
import { motion } from 'framer-motion';
import toast from 'react-hot-toast';
import {
  RiAddLine,
  RiSearchLine,
  RiEditLine,
  RiDeleteBinLine,
  RiUserLine,
} from 'react-icons/ri';
import { users } from '../../api/endpoints';
import { Card } from '../../components/ui/Card';
import Button from '../../components/ui/Button';
import Badge from '../../components/ui/Badge';
import { Table, Thead, Tbody, Tr, Th, Td } from '../../components/ui/Table';
import Pagination from '../../components/ui/Pagination';
import EmptyState from '../../components/ui/EmptyState';
import { PageSpinner } from '../../components/ui/LoadingSpinner';
import { formatDateTime, getRoleBadgeColor, cn } from '../../utils/helpers';
import UserFormModal from './UserFormModal';

const ROLE_OPTIONS = [
  { value: '', label: 'All Roles' },
  { value: 'super_admin', label: 'Super Admin' },
  { value: 'admin', label: 'Admin' },
  { value: 'employee', label: 'Employee' },
  { value: 'accountant', label: 'Accountant' },
  { value: 'customer', label: 'Customer' },
];

const STATUS_OPTIONS = [
  { value: '', label: 'All Statuses' },
  { value: 'active', label: 'Active' },
  { value: 'inactive', label: 'Inactive' },
  { value: 'suspended', label: 'Suspended' },
];

const statusBadgeVariant = {
  active: 'success',
  inactive: 'default',
  suspended: 'danger',
};

export default function UsersPage() {
  const queryClient = useQueryClient();
  const [searchParams, setSearchParams] = useSearchParams();

  // Filters
  const [search, setSearch] = useState(searchParams.get('search') || '');
  const [role, setRole] = useState(searchParams.get('role') || '');
  const [status, setStatus] = useState(searchParams.get('status') || '');
  const [page, setPage] = useState(Number(searchParams.get('page')) || 1);

  // Modal state
  const [modalOpen, setModalOpen] = useState(searchParams.get('action') === 'create');
  const [editingUser, setEditingUser] = useState(null);

  // Debounced search for query
  const [debouncedSearch, setDebouncedSearch] = useState(search);

  // Simple debounce via timeout
  const handleSearch = useCallback((val) => {
    setSearch(val);
    setPage(1);
    // Inline debounce
    clearTimeout(window.__usersSearchTimer);
    window.__usersSearchTimer = setTimeout(() => setDebouncedSearch(val), 400);
  }, []);

  const queryParams = {
    page,
    per_page: 15,
    ...(debouncedSearch && { search: debouncedSearch }),
    ...(role && { role }),
    ...(status && { status }),
  };

  const { data, isLoading } = useQuery({
    queryKey: ['users', queryParams],
    queryFn: () => users.getUsers(queryParams),
    keepPreviousData: true,
  });

  const deleteMutation = useMutation({
    mutationFn: (id) => users.deleteUser(id),
    onSuccess: () => {
      toast.success('User deleted successfully');
      queryClient.invalidateQueries({ queryKey: ['users'] });
    },
    onError: (err) => {
      toast.error(err?.response?.data?.message || 'Failed to delete user');
    },
  });

  const handleDelete = (user) => {
    if (window.confirm(`Are you sure you want to delete "${user.name}"? This action cannot be undone.`)) {
      deleteMutation.mutate(user.id);
    }
  };

  const handleEdit = (user) => {
    setEditingUser(user);
    setModalOpen(true);
  };

  const handleCreate = () => {
    setEditingUser(null);
    setModalOpen(true);
  };

  const handleCloseModal = () => {
    setModalOpen(false);
    setEditingUser(null);
    // Clear ?action=create from URL
    if (searchParams.get('action')) {
      searchParams.delete('action');
      setSearchParams(searchParams);
    }
  };

  const usersList = Array.isArray(data) ? data : (data?.data || []);
  const pagination = data?.pagination || data?.meta || {};
  const lastPage = pagination.last_page || pagination.total_pages || 1;

  return (
    <motion.div
      initial={{ opacity: 0, y: 8 }}
      animate={{ opacity: 1, y: 0 }}
      transition={{ duration: 0.3 }}
      className="space-y-6"
    >
      {/* Header */}
      <div className="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
          <h1 className="text-xl font-bold text-gray-800">Users</h1>
          <p className="text-sm text-gray-400">Manage all platform users and their roles</p>
        </div>
        <Button icon={RiAddLine} onClick={handleCreate}>
          Add User
        </Button>
      </div>

      {/* Filters */}
      <Card>
        <div className="flex flex-col gap-3 px-5 py-4 sm:flex-row sm:items-center">
          {/* Search */}
          <div className="relative flex-1">
            <div className="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-gray-400">
              <RiSearchLine size={18} />
            </div>
            <input
              type="text"
              value={search}
              onChange={(e) => handleSearch(e.target.value)}
              placeholder="Search by name, email, or phone..."
              className="w-full rounded-xl border border-gray-200 bg-white py-2.5 pl-10 pr-4 text-sm text-gray-700 placeholder-gray-400 transition focus:border-accent focus:outline-none focus:ring-2 focus:ring-accent/20 hover:border-gray-300"
            />
          </div>

          {/* Role filter */}
          <select
            value={role}
            onChange={(e) => { setRole(e.target.value); setPage(1); }}
            className="rounded-xl border border-gray-200 bg-white px-4 py-2.5 pr-10 text-sm text-gray-700 transition focus:border-accent focus:outline-none focus:ring-2 focus:ring-accent/20 hover:border-gray-300"
          >
            {ROLE_OPTIONS.map((o) => (
              <option key={o.value} value={o.value}>{o.label}</option>
            ))}
          </select>

          {/* Status filter */}
          <select
            value={status}
            onChange={(e) => { setStatus(e.target.value); setPage(1); }}
            className="rounded-xl border border-gray-200 bg-white px-4 py-2.5 pr-10 text-sm text-gray-700 transition focus:border-accent focus:outline-none focus:ring-2 focus:ring-accent/20 hover:border-gray-300"
          >
            {STATUS_OPTIONS.map((o) => (
              <option key={o.value} value={o.value}>{o.label}</option>
            ))}
          </select>
        </div>
      </Card>

      {/* Table */}
      <Card>
        {isLoading ? (
          <div className="py-20">
            <PageSpinner />
          </div>
        ) : usersList.length === 0 ? (
          <EmptyState
            icon={RiUserLine}
            title="No users found"
            subtitle={debouncedSearch || role || status ? 'Try adjusting your filters' : 'Create your first user to get started'}
            actionLabel={!debouncedSearch && !role && !status ? 'Add User' : undefined}
            onAction={!debouncedSearch && !role && !status ? handleCreate : undefined}
          />
        ) : (
          <>
            <Table>
              <Thead>
                <Tr>
                  <Th>Name</Th>
                  <Th>Email</Th>
                  <Th>Phone</Th>
                  <Th>Role</Th>
                  <Th>Status</Th>
                  <Th>Last Login</Th>
                  <Th className="text-right">Actions</Th>
                </Tr>
              </Thead>
              <Tbody>
                {usersList.map((user) => (
                  <Tr key={user.id} onClick={() => handleEdit(user)}>
                    <Td>
                      <div className="flex items-center gap-3">
                        <div className="flex h-9 w-9 flex-shrink-0 items-center justify-center rounded-full bg-gradient-to-br from-navy-700 to-navy-800 text-xs font-bold text-white">
                          {(user.name || '?').charAt(0).toUpperCase()}
                        </div>
                        <span className="font-medium text-gray-800">{user.name}</span>
                      </div>
                    </Td>
                    <Td>
                      <span className="text-gray-500">{user.email}</span>
                    </Td>
                    <Td>
                      <span className="text-gray-500">{user.phone || '---'}</span>
                    </Td>
                    <Td>
                      <span
                        className={cn(
                          'inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium capitalize',
                          getRoleBadgeColor(user.role),
                        )}
                      >
                        {(user.role || 'unknown').replace('_', ' ')}
                      </span>
                    </Td>
                    <Td>
                      <Badge variant={statusBadgeVariant[user.status] || 'default'}>
                        {(user.status || 'unknown').charAt(0).toUpperCase() + (user.status || 'unknown').slice(1)}
                      </Badge>
                    </Td>
                    <Td>
                      <span className="text-gray-400 text-xs">{user.last_login ? formatDateTime(user.last_login) : 'Never'}</span>
                    </Td>
                    <Td className="text-right">
                      <div className="flex items-center justify-end gap-1">
                        <button
                          onClick={(e) => { e.stopPropagation(); handleEdit(user); }}
                          className="rounded-lg p-2 text-gray-400 transition hover:bg-blue-50 hover:text-blue-600"
                          title="Edit"
                        >
                          <RiEditLine size={16} />
                        </button>
                        <button
                          onClick={(e) => { e.stopPropagation(); handleDelete(user); }}
                          className="rounded-lg p-2 text-gray-400 transition hover:bg-red-50 hover:text-red-600"
                          title="Delete"
                        >
                          <RiDeleteBinLine size={16} />
                        </button>
                      </div>
                    </Td>
                  </Tr>
                ))}
              </Tbody>
            </Table>

            {/* Pagination */}
            <div className="px-4 pb-4">
              <Pagination
                currentPage={page}
                lastPage={lastPage}
                onPageChange={setPage}
              />
            </div>
          </>
        )}
      </Card>

      {/* Create / Edit Modal */}
      <UserFormModal
        open={modalOpen}
        onClose={handleCloseModal}
        user={editingUser}
      />
    </motion.div>
  );
}
