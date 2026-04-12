import { useState, useMemo } from 'react';
import { useQuery } from '@tanstack/react-query';
import { motion, AnimatePresence } from 'framer-motion';
import {
  RiSearchLine,
  RiMegaphoneLine,
  RiTimeLine,
  RiEyeLine,
  RiLinkM,
  RiCheckLine,
  RiCloseLine,
  RiPauseLine,
  RiPlayLine,
  RiRefreshLine,
} from 'react-icons/ri';

import { campaigns } from '../../api/endpoints';
import { Card, CardHeader, CardBody } from '../../components/ui/Card';
import { Table, Thead, Tbody, Tr, Th, Td } from '../../components/ui/Table';
import StatusBadge from '../../components/ui/StatusBadge';
import Badge from '../../components/ui/Badge';
import Button from '../../components/ui/Button';
import Input from '../../components/ui/Input';
import Select from '../../components/ui/Select';
import Pagination from '../../components/ui/Pagination';
import EmptyState from '../../components/ui/EmptyState';
import { PageSpinner } from '../../components/ui/LoadingSpinner';
import { formatMoney, formatDate, cn } from '../../utils/helpers';

import CampaignDetailModal from './CampaignDetailModal';

const STATUS_OPTIONS = [
  { value: '', label: 'All Statuses' },
  { value: 'active', label: 'Active' },
  { value: 'pending_approval', label: 'Pending Approval' },
  { value: 'paused', label: 'Paused' },
  { value: 'completed', label: 'Completed' },
  { value: 'rejected', label: 'Rejected' },
];

const TABS = [
  { key: 'all', label: 'All Campaigns', icon: RiMegaphoneLine },
  { key: 'pending', label: 'Pending Approval', icon: RiTimeLine },
];

export default function CampaignsPage() {
  const [activeTab, setActiveTab] = useState('all');
  const [page, setPage] = useState(1);
  const [search, setSearch] = useState('');
  const [status, setStatus] = useState('');
  const [dateFrom, setDateFrom] = useState('');
  const [dateTo, setDateTo] = useState('');
  const [selectedCampaign, setSelectedCampaign] = useState(null);
  const [detailOpen, setDetailOpen] = useState(false);

  // Build query params
  const queryParams = useMemo(() => {
    const params = { page };
    if (search) params.search = search;
    if (status) params.status = status;
    if (dateFrom) params.date_from = dateFrom;
    if (dateTo) params.date_to = dateTo;
    return params;
  }, [page, search, status, dateFrom, dateTo]);

  // All campaigns query
  const allQuery = useQuery({
    queryKey: ['campaigns', 'all', queryParams],
    queryFn: () => campaigns.getCampaigns(queryParams),
    enabled: activeTab === 'all',
    keepPreviousData: true,
  });

  // Pending campaigns query
  const pendingQuery = useQuery({
    queryKey: ['campaigns', 'pending', { page }],
    queryFn: () => campaigns.getPendingCampaigns({ page }),
    enabled: activeTab === 'pending',
    keepPreviousData: true,
  });

  const activeQuery = activeTab === 'all' ? allQuery : pendingQuery;
  const campaignList = activeQuery.data?.data || activeQuery.data || [];
  const meta = activeQuery.data?.meta || activeQuery.data;
  const lastPage = meta?.last_page || 1;
  const currentPage = meta?.current_page || page;

  function handleTabChange(tab) {
    setActiveTab(tab);
    setPage(1);
  }

  function openDetail(campaign) {
    setSelectedCampaign(campaign);
    setDetailOpen(true);
  }

  function handleSearchSubmit(e) {
    e.preventDefault();
    setPage(1);
  }

  const typeBadgeVariant = (type) => {
    const t = (type || '').toLowerCase();
    if (t.includes('reach') || t.includes('awareness')) return 'info';
    if (t.includes('conversion')) return 'success';
    if (t.includes('engagement')) return 'warning';
    return 'default';
  };

  return (
    <div className="space-y-6">
      {/* Header */}
      <div>
        <h1 className="text-2xl font-bold text-gray-800">Campaigns</h1>
        <p className="mt-1 text-sm text-gray-400">
          Manage and review advertising campaigns
        </p>
      </div>

      {/* Tabs */}
      <div className="flex gap-1 rounded-xl bg-gray-100 p-1">
        {TABS.map((tab) => (
          <button
            key={tab.key}
            onClick={() => handleTabChange(tab.key)}
            className={cn(
              'flex items-center gap-2 rounded-lg px-4 py-2 text-sm font-medium transition-all',
              activeTab === tab.key
                ? 'bg-white text-gray-800 shadow-sm'
                : 'text-gray-500 hover:text-gray-700',
            )}
          >
            <tab.icon size={16} />
            {tab.label}
          </button>
        ))}
      </div>

      {/* Filters (only for "All" tab) */}
      <AnimatePresence>
        {activeTab === 'all' && (
          <motion.div
            initial={{ opacity: 0, height: 0 }}
            animate={{ opacity: 1, height: 'auto' }}
            exit={{ opacity: 0, height: 0 }}
          >
            <Card>
              <CardBody>
                <form
                  onSubmit={handleSearchSubmit}
                  className="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-5"
                >
                  <Input
                    placeholder="Search campaigns..."
                    icon={RiSearchLine}
                    value={search}
                    onChange={(e) => { setSearch(e.target.value); setPage(1); }}
                  />
                  <Select
                    options={STATUS_OPTIONS}
                    value={status}
                    onChange={(e) => { setStatus(e.target.value); setPage(1); }}
                  />
                  <Input
                    type="date"
                    placeholder="From"
                    value={dateFrom}
                    onChange={(e) => { setDateFrom(e.target.value); setPage(1); }}
                  />
                  <Input
                    type="date"
                    placeholder="To"
                    value={dateTo}
                    onChange={(e) => { setDateTo(e.target.value); setPage(1); }}
                  />
                  <Button
                    type="button"
                    variant="secondary"
                    onClick={() => {
                      setSearch('');
                      setStatus('');
                      setDateFrom('');
                      setDateTo('');
                      setPage(1);
                    }}
                  >
                    Clear
                  </Button>
                </form>
              </CardBody>
            </Card>
          </motion.div>
        )}
      </AnimatePresence>

      {/* Table */}
      <Card>
        <CardHeader
          title={activeTab === 'all' ? 'All Campaigns' : 'Pending Approval'}
          subtitle={
            meta?.total != null
              ? `${meta.total} campaign${meta.total !== 1 ? 's' : ''}`
              : undefined
          }
          action={
            <Button
              variant="ghost"
              size="sm"
              icon={RiRefreshLine}
              onClick={() => activeQuery.refetch()}
              loading={activeQuery.isFetching}
            >
              Refresh
            </Button>
          }
        />

        {activeQuery.isLoading ? (
          <PageSpinner />
        ) : !Array.isArray(campaignList) || campaignList.length === 0 ? (
          <EmptyState
            icon={RiMegaphoneLine}
            title="No campaigns found"
            subtitle={
              activeTab === 'pending'
                ? 'No campaigns are waiting for approval.'
                : 'Try adjusting your filters.'
            }
          />
        ) : (
          <>
            <Table>
              <Thead>
                <Tr>
                  <Th>Campaign</Th>
                  <Th>Customer</Th>
                  <Th>Type</Th>
                  <Th>Budget</Th>
                  <Th>Spent</Th>
                  <Th>Status</Th>
                  <Th>Created</Th>
                  <Th>Actions</Th>
                </Tr>
              </Thead>
              <Tbody>
                {campaignList.map((c) => (
                  <Tr key={c.id}>
                    <Td>
                      <span className="font-medium text-gray-800">
                        {c.name || c.campaign_name}
                      </span>
                    </Td>
                    <Td>{c.customer?.name || c.user?.name || '—'}</Td>
                    <Td>
                      <Badge variant={typeBadgeVariant(c.type || c.campaign_type?.name)}>
                        {c.type || c.campaign_type?.name || '—'}
                      </Badge>
                    </Td>
                    <Td>{formatMoney(c.budget)}</Td>
                    <Td>{formatMoney(c.spent || c.amount_spent || 0)}</Td>
                    <Td>
                      <StatusBadge status={c.status} />
                    </Td>
                    <Td>{formatDate(c.created_at)}</Td>
                    <Td>
                      <div className="flex items-center gap-1">
                        <button
                          onClick={() => openDetail(c)}
                          className="rounded-lg p-1.5 text-gray-400 transition hover:bg-gray-100 hover:text-gray-600"
                          title="View"
                        >
                          <RiEyeLine size={16} />
                        </button>

                        {c.status === 'pending_approval' && (
                          <>
                            <button
                              onClick={() => openDetail(c)}
                              className="rounded-lg p-1.5 text-emerald-400 transition hover:bg-emerald-50 hover:text-emerald-600"
                              title="Approve"
                            >
                              <RiCheckLine size={16} />
                            </button>
                            <button
                              onClick={() => openDetail(c)}
                              className="rounded-lg p-1.5 text-red-400 transition hover:bg-red-50 hover:text-red-600"
                              title="Reject"
                            >
                              <RiCloseLine size={16} />
                            </button>
                          </>
                        )}

                        {c.status === 'active' && (
                          <button
                            onClick={() => openDetail(c)}
                            className="rounded-lg p-1.5 text-orange-400 transition hover:bg-orange-50 hover:text-orange-600"
                            title="Pause"
                          >
                            <RiPauseLine size={16} />
                          </button>
                        )}

                        {c.status === 'paused' && (
                          <button
                            onClick={() => openDetail(c)}
                            className="rounded-lg p-1.5 text-blue-400 transition hover:bg-blue-50 hover:text-blue-600"
                            title="Resume"
                          >
                            <RiPlayLine size={16} />
                          </button>
                        )}

                        <button
                          onClick={() => openDetail(c)}
                          className="rounded-lg p-1.5 text-gray-400 transition hover:bg-gray-100 hover:text-gray-600"
                          title="Set Link"
                        >
                          <RiLinkM size={16} />
                        </button>
                      </div>
                    </Td>
                  </Tr>
                ))}
              </Tbody>
            </Table>

            <CardBody>
              <Pagination
                currentPage={currentPage}
                lastPage={lastPage}
                onPageChange={setPage}
              />
            </CardBody>
          </>
        )}
      </Card>

      {/* Detail Modal */}
      <CampaignDetailModal
        open={detailOpen}
        onClose={() => { setDetailOpen(false); setSelectedCampaign(null); }}
        campaignId={selectedCampaign?.id}
        onMutationSuccess={() => {
          allQuery.refetch();
          pendingQuery.refetch();
        }}
      />
    </div>
  );
}
