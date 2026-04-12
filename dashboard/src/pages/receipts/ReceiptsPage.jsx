import { useState, useCallback } from 'react';
import { useQuery, useMutation, useQueryClient } from '@tanstack/react-query';
import toast from 'react-hot-toast';
import {
  RiCheckLine,
  RiCloseLine,
  RiSearchLine,
  RiFileList3Line,
  RiImageLine,
} from 'react-icons/ri';
import { receipts } from '../../api/endpoints';
import { Card, CardBody } from '../../components/ui/Card';
import { Table, Thead, Tbody, Tr, Th, Td } from '../../components/ui/Table';
import Badge from '../../components/ui/Badge';
import Button from '../../components/ui/Button';
import Input from '../../components/ui/Input';
import Modal from '../../components/ui/Modal';
import Pagination from '../../components/ui/Pagination';
import EmptyState from '../../components/ui/EmptyState';
import { PageSpinner } from '../../components/ui/LoadingSpinner';
import { formatMoney, formatDateTime } from '../../utils/helpers';

const STATUS_BADGE = {
  pending: 'warning',
  approved: 'success',
  rejected: 'danger',
};

const TABS = [
  { key: 'all', label: 'All' },
  { key: 'pending', label: 'Pending' },
];

export default function ReceiptsPage() {
  const queryClient = useQueryClient();

  // -- Local state --
  const [tab, setTab] = useState('all');
  const [page, setPage] = useState(1);
  const [search, setSearch] = useState('');
  const [rejectModal, setRejectModal] = useState({ open: false, id: null });
  const [rejectReason, setRejectReason] = useState('');
  const [previewUrl, setPreviewUrl] = useState(null);

  // -- Queries --
  const queryKey = tab === 'pending'
    ? ['receipts', 'pending', { page, search }]
    : ['receipts', 'all', { page, search }];

  const fetcher = tab === 'pending' ? receipts.getPendingReceipts : receipts.getReceipts;

  const { data, isLoading } = useQuery({
    queryKey,
    queryFn: () => fetcher({ page, search: search || undefined }),
    keepPreviousData: true,
  });

  const list = data?.data ?? data?.receipts ?? data ?? [];
  const items = Array.isArray(list) ? list : [];
  const pagination = data?.meta ?? data?.pagination ?? {};
  const lastPage = pagination.last_page ?? pagination.lastPage ?? 1;
  const currentPage = pagination.current_page ?? pagination.currentPage ?? page;

  // -- Mutations --
  const approveMutation = useMutation({
    mutationFn: (id) => receipts.approveReceipt(id),
    onSuccess: () => {
      toast.success('Receipt approved');
      queryClient.invalidateQueries({ queryKey: ['receipts'] });
    },
    onError: (err) => toast.error(err.message || 'Failed to approve'),
  });

  const rejectMutation = useMutation({
    mutationFn: ({ id, reason }) => receipts.rejectReceipt(id, { reason }),
    onSuccess: () => {
      toast.success('Receipt rejected');
      setRejectModal({ open: false, id: null });
      setRejectReason('');
      queryClient.invalidateQueries({ queryKey: ['receipts'] });
    },
    onError: (err) => toast.error(err.message || 'Failed to reject'),
  });

  // -- Handlers --
  const handleApprove = useCallback(
    (id) => {
      approveMutation.mutate(id);
    },
    [approveMutation],
  );

  const openRejectModal = useCallback((id) => {
    setRejectModal({ open: true, id });
    setRejectReason('');
  }, []);

  const handleReject = useCallback(() => {
    if (!rejectReason.trim()) {
      toast.error('Please provide a reason');
      return;
    }
    rejectMutation.mutate({ id: rejectModal.id, reason: rejectReason });
  }, [rejectModal.id, rejectReason, rejectMutation]);

  const handleTabChange = useCallback((key) => {
    setTab(key);
    setPage(1);
  }, []);

  const handleSearch = useCallback((e) => {
    setSearch(e.target.value);
    setPage(1);
  }, []);

  // -- Render --
  if (isLoading && items.length === 0) return <PageSpinner />;

  return (
    <div className="space-y-6">
      {/* Header */}
      <div className="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
          <h1 className="text-2xl font-bold text-gray-800">Receipts</h1>
          <p className="mt-1 text-sm text-gray-400">Manage payment receipts and approvals</p>
        </div>
      </div>

      {/* Tabs + Search */}
      <div className="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div className="flex gap-1 rounded-xl bg-gray-100 p-1">
          {TABS.map((t) => (
            <button
              key={t.key}
              onClick={() => handleTabChange(t.key)}
              className={`rounded-lg px-4 py-2 text-sm font-medium transition-all ${
                tab === t.key
                  ? 'bg-white text-gray-800 shadow-sm'
                  : 'text-gray-500 hover:text-gray-700'
              }`}
            >
              {t.label}
            </button>
          ))}
        </div>

        <div className="w-full sm:w-72">
          <Input
            placeholder="Search receipts..."
            icon={RiSearchLine}
            value={search}
            onChange={handleSearch}
          />
        </div>
      </div>

      {/* Table */}
      <Card>
        <CardBody className="p-0">
          {items.length === 0 ? (
            <EmptyState
              icon={RiFileList3Line}
              title="No receipts found"
              subtitle={search ? 'Try adjusting your search' : 'No receipts to display'}
            />
          ) : (
            <>
              <Table>
                <Thead>
                  <Tr>
                    <Th>#</Th>
                    <Th>Customer</Th>
                    <Th>Amount</Th>
                    <Th>Uploaded By</Th>
                    <Th>Status</Th>
                    <Th>Date</Th>
                    <Th>Actions</Th>
                  </Tr>
                </Thead>
                <Tbody>
                  {items.map((receipt) => {
                    const status = (receipt.status || '').toLowerCase();
                    const isPending = status === 'pending';

                    return (
                      <Tr key={receipt.id}>
                        <Td className="font-medium text-gray-800">
                          #{receipt.id}
                        </Td>
                        <Td>
                          <div>
                            <p className="font-medium text-gray-800">
                              {receipt.customer_name || receipt.customer?.name || '--'}
                            </p>
                            <p className="text-xs text-gray-400">
                              {receipt.customer_email || receipt.customer?.email || ''}
                            </p>
                          </div>
                        </Td>
                        <Td className="font-semibold text-gray-800">
                          {formatMoney(receipt.amount)}
                        </Td>
                        <Td>{receipt.uploaded_by_name || receipt.uploaded_by?.name || '--'}</Td>
                        <Td>
                          <Badge variant={STATUS_BADGE[status] || 'default'}>
                            {status.charAt(0).toUpperCase() + status.slice(1)}
                          </Badge>
                        </Td>
                        <Td className="text-gray-500">
                          {formatDateTime(receipt.created_at)}
                        </Td>
                        <Td>
                          <div className="flex items-center gap-1">
                            {/* View image */}
                            {(receipt.image_url || receipt.image) && (
                              <button
                                onClick={() =>
                                  setPreviewUrl(receipt.image_url || receipt.image)
                                }
                                className="rounded-lg p-1.5 text-gray-400 transition hover:bg-blue-50 hover:text-blue-600"
                                title="View receipt"
                              >
                                <RiImageLine size={18} />
                              </button>
                            )}

                            {isPending && (
                              <>
                                <button
                                  onClick={() => handleApprove(receipt.id)}
                                  disabled={approveMutation.isPending}
                                  className="rounded-lg p-1.5 text-gray-400 transition hover:bg-emerald-50 hover:text-emerald-600 disabled:opacity-50"
                                  title="Approve"
                                >
                                  <RiCheckLine size={18} />
                                </button>
                                <button
                                  onClick={() => openRejectModal(receipt.id)}
                                  className="rounded-lg p-1.5 text-gray-400 transition hover:bg-red-50 hover:text-red-600"
                                  title="Reject"
                                >
                                  <RiCloseLine size={18} />
                                </button>
                              </>
                            )}
                          </div>
                        </Td>
                      </Tr>
                    );
                  })}
                </Tbody>
              </Table>

              <div className="px-4 pb-4">
                <Pagination
                  currentPage={currentPage}
                  lastPage={lastPage}
                  onPageChange={setPage}
                />
              </div>
            </>
          )}
        </CardBody>
      </Card>

      {/* Reject Modal */}
      <Modal
        open={rejectModal.open}
        onClose={() => setRejectModal({ open: false, id: null })}
        title="Reject Receipt"
        size="sm"
        footer={
          <>
            <Button
              variant="ghost"
              size="sm"
              onClick={() => setRejectModal({ open: false, id: null })}
            >
              Cancel
            </Button>
            <Button
              variant="danger"
              size="sm"
              loading={rejectMutation.isPending}
              onClick={handleReject}
            >
              Reject
            </Button>
          </>
        }
      >
        <div>
          <label className="mb-1.5 block text-sm font-medium text-gray-700">
            Reason for rejection
          </label>
          <textarea
            rows={3}
            value={rejectReason}
            onChange={(e) => setRejectReason(e.target.value)}
            placeholder="Explain why this receipt is being rejected..."
            className="w-full rounded-xl border border-gray-200 px-4 py-2.5 text-sm text-gray-700 placeholder-gray-400 transition-all duration-200 focus:border-accent focus:outline-none focus:ring-2 focus:ring-accent/20 hover:border-gray-300"
          />
        </div>
      </Modal>

      {/* Image Preview Modal */}
      <Modal
        open={!!previewUrl}
        onClose={() => setPreviewUrl(null)}
        title="Receipt Image"
        size="lg"
      >
        {previewUrl && (
          <div className="flex items-center justify-center">
            <img
              src={previewUrl}
              alt="Receipt"
              className="max-h-[70vh] rounded-lg object-contain"
            />
          </div>
        )}
        <div className="mt-4 text-center">
          <a
            href={previewUrl}
            target="_blank"
            rel="noopener noreferrer"
            className="text-sm font-medium text-accent hover:underline"
          >
            Open in new tab
          </a>
        </div>
      </Modal>
    </div>
  );
}
