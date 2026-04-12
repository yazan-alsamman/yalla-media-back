import { useState, useMemo } from 'react';
import { useQuery } from '@tanstack/react-query';
import { motion, AnimatePresence } from 'framer-motion';
import {
  RiWalletLine,
  RiExchangeLine,
  RiLineChartLine,
  RiSearchLine,
  RiAddLine,
  RiRefreshLine,
  RiArrowUpLine,
  RiArrowDownLine,
  RiMoneyDollarCircleLine,
  RiShoppingCartLine,
  RiRefundLine,
  RiPercentLine,
} from 'react-icons/ri';

import { wallets } from '../../api/endpoints';
import { Card, CardHeader, CardBody } from '../../components/ui/Card';
import { Table, Thead, Tbody, Tr, Th, Td } from '../../components/ui/Table';
import Badge from '../../components/ui/Badge';
import Button from '../../components/ui/Button';
import Input from '../../components/ui/Input';
import Select from '../../components/ui/Select';
import Pagination from '../../components/ui/Pagination';
import EmptyState from '../../components/ui/EmptyState';
import StatCard from '../../components/ui/StatCard';
import { PageSpinner } from '../../components/ui/LoadingSpinner';
import { formatMoney, formatDate, formatDateTime, cn } from '../../utils/helpers';

import TopUpModal from './TopUpModal';

const TABS = [
  { key: 'wallets', label: 'Customer Wallets', icon: RiWalletLine },
  { key: 'transactions', label: 'Transactions', icon: RiExchangeLine },
  { key: 'profits', label: 'Profits', icon: RiLineChartLine },
];

const TX_TYPE_OPTIONS = [
  { value: '', label: 'All Types' },
  { value: 'deposit', label: 'Deposit' },
  { value: 'withdrawal', label: 'Withdrawal' },
  { value: 'spending', label: 'Spending' },
  { value: 'refund', label: 'Refund' },
  { value: 'top_up', label: 'Top Up' },
];

const txTypeBadge = (type) => {
  const t = (type || '').toLowerCase();
  if (t.includes('deposit') || t.includes('top_up') || t.includes('top-up'))
    return { variant: 'success', label: type };
  if (t.includes('withdraw') || t.includes('spending'))
    return { variant: 'danger', label: type };
  if (t.includes('refund'))
    return { variant: 'warning', label: type };
  return { variant: 'default', label: type };
};

export default function WalletsPage() {
  const [activeTab, setActiveTab] = useState('wallets');

  // ── Wallets state ──
  const [walletsPage, setWalletsPage] = useState(1);
  const [walletsSearch, setWalletsSearch] = useState('');
  const [topUpOpen, setTopUpOpen] = useState(false);
  const [topUpUser, setTopUpUser] = useState(null);

  // ── Transactions state ──
  const [txPage, setTxPage] = useState(1);
  const [txType, setTxType] = useState('');
  const [txDateFrom, setTxDateFrom] = useState('');
  const [txDateTo, setTxDateTo] = useState('');
  const [txSearch, setTxSearch] = useState('');

  // ── Profits state ──
  const [profitsDateFrom, setProfitsDateFrom] = useState('');
  const [profitsDateTo, setProfitsDateTo] = useState('');

  // ── Queries ──

  const walletsParams = useMemo(() => {
    const p = { page: walletsPage };
    if (walletsSearch) p.search = walletsSearch;
    return p;
  }, [walletsPage, walletsSearch]);

  const walletsQuery = useQuery({
    queryKey: ['wallets', walletsParams],
    queryFn: () => wallets.getWallets(walletsParams),
    enabled: activeTab === 'wallets',
    keepPreviousData: true,
  });

  const txParams = useMemo(() => {
    const p = { page: txPage };
    if (txType) p.type = txType;
    if (txDateFrom) p.date_from = txDateFrom;
    if (txDateTo) p.date_to = txDateTo;
    if (txSearch) p.search = txSearch;
    return p;
  }, [txPage, txType, txDateFrom, txDateTo, txSearch]);

  const txQuery = useQuery({
    queryKey: ['transactions', txParams],
    queryFn: () => wallets.getTransactions(txParams),
    enabled: activeTab === 'transactions',
    keepPreviousData: true,
  });

  const profitsParams = useMemo(() => {
    const p = {};
    if (profitsDateFrom) p.date_from = profitsDateFrom;
    if (profitsDateTo) p.date_to = profitsDateTo;
    return p;
  }, [profitsDateFrom, profitsDateTo]);

  const profitsQuery = useQuery({
    queryKey: ['profits', profitsParams],
    queryFn: () => wallets.getProfits(profitsParams),
    enabled: activeTab === 'profits',
  });

  // ── Data extraction ──

  const walletList = walletsQuery.data?.data || walletsQuery.data || [];
  const walletsMeta = walletsQuery.data?.meta || walletsQuery.data;

  const txList = txQuery.data?.data || txQuery.data || [];
  const txMeta = txQuery.data?.meta || txQuery.data;

  const profits = profitsQuery.data || {};

  function handleTabChange(tab) {
    setActiveTab(tab);
  }

  function openTopUp(user = null) {
    setTopUpUser(user);
    setTopUpOpen(true);
  }

  return (
    <div className="space-y-6">
      {/* Header */}
      <div>
        <h1 className="text-2xl font-bold text-gray-800">Wallets & Finance</h1>
        <p className="mt-1 text-sm text-gray-400">
          Manage customer balances, transactions, and financials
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

      {/* ════════════════════════════════════════ */}
      {/*  Tab 1: Customer Wallets                */}
      {/* ════════════════════════════════════════ */}
      {activeTab === 'wallets' && (
        <motion.div
          key="wallets"
          initial={{ opacity: 0, y: 8 }}
          animate={{ opacity: 1, y: 0 }}
          className="space-y-4"
        >
          <Card>
            <CardHeader
              title="Customer Wallets"
              subtitle={
                walletsMeta?.total != null
                  ? `${walletsMeta.total} wallet${walletsMeta.total !== 1 ? 's' : ''}`
                  : undefined
              }
              action={
                <div className="flex items-center gap-2">
                  <Button
                    variant="ghost"
                    size="sm"
                    icon={RiRefreshLine}
                    onClick={() => walletsQuery.refetch()}
                    loading={walletsQuery.isFetching}
                  >
                    Refresh
                  </Button>
                </div>
              }
            />

            {/* Search */}
            <CardBody className="border-b border-gray-100 pb-4">
              <div className="max-w-sm">
                <Input
                  placeholder="Search by name or email..."
                  icon={RiSearchLine}
                  value={walletsSearch}
                  onChange={(e) => {
                    setWalletsSearch(e.target.value);
                    setWalletsPage(1);
                  }}
                />
              </div>
            </CardBody>

            {walletsQuery.isLoading ? (
              <PageSpinner />
            ) : !Array.isArray(walletList) || walletList.length === 0 ? (
              <EmptyState
                icon={RiWalletLine}
                title="No wallets found"
                subtitle="Try adjusting your search."
              />
            ) : (
              <>
                <Table>
                  <Thead>
                    <Tr>
                      <Th>Customer</Th>
                      <Th>Email</Th>
                      <Th>Balance</Th>
                      <Th>Total Deposited</Th>
                      <Th>Total Spent</Th>
                      <Th>Actions</Th>
                    </Tr>
                  </Thead>
                  <Tbody>
                    {walletList.map((w) => (
                      <Tr key={w.id || w.user_id}>
                        <Td>
                          <span className="font-medium text-gray-800">
                            {w.user?.name || w.name || '—'}
                          </span>
                        </Td>
                        <Td className="text-gray-500">
                          {w.user?.email || w.email || '—'}
                        </Td>
                        <Td>
                          <span className="font-semibold text-gray-800">
                            {formatMoney(w.balance)}
                          </span>
                        </Td>
                        <Td className="text-emerald-600">
                          {formatMoney(w.total_deposited || w.total_deposits || 0)}
                        </Td>
                        <Td className="text-red-500">
                          {formatMoney(w.total_spent || w.total_spending || 0)}
                        </Td>
                        <Td>
                          <Button
                            variant="outline"
                            size="sm"
                            icon={RiAddLine}
                            onClick={() =>
                              openTopUp({
                                user_id: w.user_id || w.user?.id || w.id,
                                name: w.user?.name || w.name,
                                email: w.user?.email || w.email,
                                balance: w.balance,
                              })
                            }
                          >
                            Top Up
                          </Button>
                        </Td>
                      </Tr>
                    ))}
                  </Tbody>
                </Table>

                <CardBody>
                  <Pagination
                    currentPage={walletsMeta?.current_page || walletsPage}
                    lastPage={walletsMeta?.last_page || 1}
                    onPageChange={setWalletsPage}
                  />
                </CardBody>
              </>
            )}
          </Card>
        </motion.div>
      )}

      {/* ════════════════════════════════════════ */}
      {/*  Tab 2: Transactions                    */}
      {/* ════════════════════════════════════════ */}
      {activeTab === 'transactions' && (
        <motion.div
          key="transactions"
          initial={{ opacity: 0, y: 8 }}
          animate={{ opacity: 1, y: 0 }}
          className="space-y-4"
        >
          {/* Filters */}
          <Card>
            <CardBody>
              <div className="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-5">
                <Input
                  placeholder="Search user..."
                  icon={RiSearchLine}
                  value={txSearch}
                  onChange={(e) => { setTxSearch(e.target.value); setTxPage(1); }}
                />
                <Select
                  options={TX_TYPE_OPTIONS}
                  value={txType}
                  onChange={(e) => { setTxType(e.target.value); setTxPage(1); }}
                />
                <Input
                  type="date"
                  value={txDateFrom}
                  onChange={(e) => { setTxDateFrom(e.target.value); setTxPage(1); }}
                />
                <Input
                  type="date"
                  value={txDateTo}
                  onChange={(e) => { setTxDateTo(e.target.value); setTxPage(1); }}
                />
                <Button
                  variant="secondary"
                  onClick={() => {
                    setTxSearch('');
                    setTxType('');
                    setTxDateFrom('');
                    setTxDateTo('');
                    setTxPage(1);
                  }}
                >
                  Clear
                </Button>
              </div>
            </CardBody>
          </Card>

          <Card>
            <CardHeader
              title="Transactions"
              subtitle={
                txMeta?.total != null
                  ? `${txMeta.total} transaction${txMeta.total !== 1 ? 's' : ''}`
                  : undefined
              }
              action={
                <Button
                  variant="ghost"
                  size="sm"
                  icon={RiRefreshLine}
                  onClick={() => txQuery.refetch()}
                  loading={txQuery.isFetching}
                >
                  Refresh
                </Button>
              }
            />

            {txQuery.isLoading ? (
              <PageSpinner />
            ) : !Array.isArray(txList) || txList.length === 0 ? (
              <EmptyState
                icon={RiExchangeLine}
                title="No transactions found"
                subtitle="Try adjusting your filters."
              />
            ) : (
              <>
                <Table>
                  <Thead>
                    <Tr>
                      <Th>User</Th>
                      <Th>Type</Th>
                      <Th>Amount</Th>
                      <Th>Balance Before</Th>
                      <Th>Balance After</Th>
                      <Th>Description</Th>
                      <Th>Date</Th>
                    </Tr>
                  </Thead>
                  <Tbody>
                    {txList.map((tx) => {
                      const badge = txTypeBadge(tx.type);
                      const isPositive =
                        (tx.type || '').toLowerCase().includes('deposit') ||
                        (tx.type || '').toLowerCase().includes('top_up') ||
                        (tx.type || '').toLowerCase().includes('top-up') ||
                        (tx.type || '').toLowerCase().includes('refund');

                      return (
                        <Tr key={tx.id}>
                          <Td>
                            <div>
                              <p className="font-medium text-gray-800">
                                {tx.user?.name || '—'}
                              </p>
                              <p className="text-xs text-gray-400">
                                {tx.user?.email || ''}
                              </p>
                            </div>
                          </Td>
                          <Td>
                            <Badge variant={badge.variant}>
                              {badge.label}
                            </Badge>
                          </Td>
                          <Td>
                            <span
                              className={cn(
                                'font-semibold',
                                isPositive ? 'text-emerald-600' : 'text-red-500',
                              )}
                            >
                              {isPositive ? '+' : '-'}
                              {formatMoney(Math.abs(tx.amount))}
                            </span>
                          </Td>
                          <Td>{formatMoney(tx.balance_before)}</Td>
                          <Td>{formatMoney(tx.balance_after)}</Td>
                          <Td>
                            <span className="max-w-[200px] truncate text-gray-500">
                              {tx.description || '—'}
                            </span>
                          </Td>
                          <Td>{formatDateTime(tx.created_at)}</Td>
                        </Tr>
                      );
                    })}
                  </Tbody>
                </Table>

                <CardBody>
                  <Pagination
                    currentPage={txMeta?.current_page || txPage}
                    lastPage={txMeta?.last_page || 1}
                    onPageChange={setTxPage}
                  />
                </CardBody>
              </>
            )}
          </Card>
        </motion.div>
      )}

      {/* ════════════════════════════════════════ */}
      {/*  Tab 3: Profits                         */}
      {/* ════════════════════════════════════════ */}
      {activeTab === 'profits' && (
        <motion.div
          key="profits"
          initial={{ opacity: 0, y: 8 }}
          animate={{ opacity: 1, y: 0 }}
          className="space-y-4"
        >
          {/* Date Range Picker */}
          <Card>
            <CardBody>
              <div className="flex flex-wrap items-end gap-4">
                <Input
                  label="From"
                  type="date"
                  value={profitsDateFrom}
                  onChange={(e) => setProfitsDateFrom(e.target.value)}
                  className="max-w-[200px]"
                />
                <Input
                  label="To"
                  type="date"
                  value={profitsDateTo}
                  onChange={(e) => setProfitsDateTo(e.target.value)}
                  className="max-w-[200px]"
                />
                <Button
                  variant="secondary"
                  size="sm"
                  onClick={() => {
                    setProfitsDateFrom('');
                    setProfitsDateTo('');
                  }}
                >
                  Clear
                </Button>
                <Button
                  variant="ghost"
                  size="sm"
                  icon={RiRefreshLine}
                  onClick={() => profitsQuery.refetch()}
                  loading={profitsQuery.isFetching}
                >
                  Refresh
                </Button>
              </div>
            </CardBody>
          </Card>

          {profitsQuery.isLoading ? (
            <PageSpinner />
          ) : (
            <>
              {/* Stat Cards */}
              <div className="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-5">
                <StatCard
                  title="Total Deposits"
                  value={formatMoney(profits.total_deposits || 0)}
                  icon={RiArrowDownLine}
                  color="emerald"
                />
                <StatCard
                  title="Total Spending"
                  value={formatMoney(profits.total_spending || profits.total_spent || 0)}
                  icon={RiShoppingCartLine}
                  color="rose"
                />
                <StatCard
                  title="Total Refunds"
                  value={formatMoney(profits.total_refunds || 0)}
                  icon={RiRefundLine}
                  color="amber"
                />
                <StatCard
                  title="Net Revenue"
                  value={formatMoney(profits.net_revenue || profits.net_profit || 0)}
                  icon={RiPercentLine}
                  color="violet"
                />
                <StatCard
                  title="Total Balance"
                  value={formatMoney(profits.total_balance || 0)}
                  icon={RiMoneyDollarCircleLine}
                  color="blue"
                />
              </div>

              {/* Summary Card */}
              <Card>
                <CardHeader title="Financial Summary" />
                <CardBody>
                  <div className="space-y-4">
                    <SummaryRow
                      label="Total Deposits"
                      value={formatMoney(profits.total_deposits || 0)}
                      color="text-emerald-600"
                    />
                    <SummaryRow
                      label="Total Spending"
                      value={formatMoney(profits.total_spending || profits.total_spent || 0)}
                      color="text-red-500"
                      negative
                    />
                    <SummaryRow
                      label="Total Refunds"
                      value={formatMoney(profits.total_refunds || 0)}
                      color="text-amber-600"
                    />
                    <div className="border-t border-gray-200 pt-3">
                      <SummaryRow
                        label="Net Revenue"
                        value={formatMoney(profits.net_revenue || profits.net_profit || 0)}
                        color="text-violet-600"
                        bold
                      />
                    </div>
                    <SummaryRow
                      label="Total Customer Balance"
                      value={formatMoney(profits.total_balance || 0)}
                      color="text-blue-600"
                    />
                  </div>
                </CardBody>
              </Card>
            </>
          )}
        </motion.div>
      )}

      {/* Top Up Modal */}
      <TopUpModal
        open={topUpOpen}
        onClose={() => {
          setTopUpOpen(false);
          setTopUpUser(null);
        }}
        user={topUpUser}
        onSuccess={() => walletsQuery.refetch()}
      />
    </div>
  );
}

// ── Helper component ──
function SummaryRow({ label, value, color, negative, bold }) {
  return (
    <div className="flex items-center justify-between">
      <span className={cn('text-sm', bold ? 'font-semibold text-gray-800' : 'text-gray-500')}>
        {negative && '- '}
        {label}
      </span>
      <span className={cn('text-sm font-semibold', color)}>{value}</span>
    </div>
  );
}
