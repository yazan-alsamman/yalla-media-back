import { useState, useMemo } from 'react';
import { useQuery } from '@tanstack/react-query';
import {
  BarChart, Bar, LineChart, Line, PieChart, Pie, Cell,
  XAxis, YAxis, CartesianGrid, Tooltip, ResponsiveContainer, Legend,
  AreaChart, Area,
} from 'recharts';
import {
  RiMoneyDollarCircleLine, RiAdvertisementLine, RiMetaLine, RiLineChartLine,
  RiPercentLine, RiUserLine, RiTimeLine, RiLoginCircleLine, RiCalendarLine,
  RiZzzLine, RiWallet3Line, RiTeamLine, RiMegaphoneLine, RiEyeLine,
  RiCursorLine, RiDownloadLine, RiBarChartLine, RiFileChartLine,
  RiCheckLine, RiCloseLine, RiAlertLine, RiFileList3Line, RiGroupLine,
  RiHandCoinLine, RiExchangeDollarLine, RiPieChartLine, RiShieldCheckLine,
} from 'react-icons/ri';
import dayjs from 'dayjs';
import { reports } from '../../api/endpoints';
import { Card, CardHeader, CardBody } from '../../components/ui/Card';
import { Table, Thead, Tbody, Tr, Th, Td } from '../../components/ui/Table';
import StatCard from '../../components/ui/StatCard';
import Badge from '../../components/ui/Badge';
import Button from '../../components/ui/Button';
import Select from '../../components/ui/Select';
import Modal from '../../components/ui/Modal';
import Pagination from '../../components/ui/Pagination';
import EmptyState from '../../components/ui/EmptyState';
import { PageSpinner } from '../../components/ui/LoadingSpinner';
import { formatMoney, formatNumber, formatDate, formatDateTime, cn } from '../../utils/helpers';

// ── Colors ──
const COLORS = ['#f59e0b', '#3b82f6', '#10b981', '#8b5cf6', '#ef4444', '#06b6d4', '#f97316', '#ec4899'];
const PIE_COLORS = ['#10b981', '#3b82f6', '#f59e0b', '#8b5cf6', '#ef4444', '#6366f1', '#14b8a6', '#f97316'];

const TABS = [
  { key: 'financial', label: 'Financial', icon: RiMoneyDollarCircleLine },
  { key: 'campaigns', label: 'Campaigns', icon: RiMegaphoneLine },
  { key: 'customers', label: 'Customers', icon: RiGroupLine },
  { key: 'employees', label: 'Employees', icon: RiTeamLine },
  { key: 'accountant', label: 'Accountant', icon: RiFileList3Line },
];

// ── Shared Components ────────────────────────────────

function DateRangeFilter({ dateFrom, dateTo, onFromChange, onToChange, children }) {
  return (
    <Card>
      <CardBody>
        <div className="flex flex-wrap items-end gap-4">
          <div className="w-44">
            <label className="mb-1.5 block text-sm font-medium text-gray-700">From</label>
            <input
              type="date"
              value={dateFrom}
              onChange={(e) => onFromChange(e.target.value)}
              className="w-full rounded-xl border border-gray-200 px-4 py-2.5 text-sm text-gray-700 transition-all focus:border-accent focus:outline-none focus:ring-2 focus:ring-accent/20 hover:border-gray-300"
            />
          </div>
          <div className="w-44">
            <label className="mb-1.5 block text-sm font-medium text-gray-700">To</label>
            <input
              type="date"
              value={dateTo}
              onChange={(e) => onToChange(e.target.value)}
              className="w-full rounded-xl border border-gray-200 px-4 py-2.5 text-sm text-gray-700 transition-all focus:border-accent focus:outline-none focus:ring-2 focus:ring-accent/20 hover:border-gray-300"
            />
          </div>
          {children}
        </div>
      </CardBody>
    </Card>
  );
}

function ExportButtons({ reportType, dateFrom, dateTo, filters = {} }) {
  const handleExport = (format) => {
    reports.exportReport({ type: reportType, format, date_from: dateFrom, date_to: dateTo, ...filters });
  };
  return (
    <div className="flex gap-2">
      <Button variant="outline" size="sm" icon={RiDownloadLine} onClick={() => handleExport('csv')}>
        CSV
      </Button>
      <Button variant="outline" size="sm" icon={RiDownloadLine} onClick={() => handleExport('excel')}>
        Excel
      </Button>
    </div>
  );
}

function MiniStat({ icon: Icon, label, value }) {
  return (
    <div className="rounded-lg bg-gray-50 px-3 py-2">
      <div className="flex items-center gap-1.5 text-gray-400">
        <Icon size={14} />
        <span className="text-[11px] font-medium uppercase tracking-wider">{label}</span>
      </div>
      <p className="mt-0.5 text-sm font-semibold text-gray-700">{value}</p>
    </div>
  );
}

function CustomTooltip({ active, payload, label, formatter }) {
  if (!active || !payload?.length) return null;
  return (
    <div className="rounded-xl border border-gray-100 bg-white px-4 py-3 shadow-lg">
      <p className="mb-1 text-xs font-medium text-gray-500">{label}</p>
      {payload.map((entry, i) => (
        <p key={i} className="text-sm font-semibold" style={{ color: entry.color }}>
          {entry.name}: {formatter ? formatter(entry.value) : entry.value}
        </p>
      ))}
    </div>
  );
}

// ━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━
//  1. FINANCIAL TAB
// ━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━

function FinancialTab() {
  const [dateFrom, setDateFrom] = useState(dayjs().subtract(30, 'day').format('YYYY-MM-DD'));
  const [dateTo, setDateTo] = useState(dayjs().format('YYYY-MM-DD'));
  const [groupBy, setGroupBy] = useState('daily');

  const { data, isLoading } = useQuery({
    queryKey: ['reports', 'financial', dateFrom, dateTo, groupBy],
    queryFn: () => reports.getFinancialReport({ date_from: dateFrom, date_to: dateTo, group_by: groupBy }),
  });

  const summary = data?.summary ?? {};
  const timeline = data?.timeline ?? [];
  const breakdown = data?.breakdown ?? [];

  const stats = [
    { title: 'Total Deposits', value: formatMoney(summary.total_deposits), icon: RiMoneyDollarCircleLine, color: 'emerald', trend: summary.deposits_trend, trendLabel: 'vs prev period' },
    { title: 'Campaign Spending', value: formatMoney(summary.campaign_spending), icon: RiAdvertisementLine, color: 'blue', trend: summary.spending_trend, trendLabel: 'vs prev period' },
    { title: 'Meta Spend', value: formatMoney(summary.meta_spend), icon: RiMetaLine, color: 'violet', trend: summary.meta_trend, trendLabel: 'vs prev period' },
    { title: 'Net Revenue', value: formatMoney(summary.net_revenue), icon: RiLineChartLine, color: 'amber', trend: summary.revenue_trend, trendLabel: 'vs prev period' },
    { title: 'Profit Margin', value: summary.profit_margin != null ? `${Number(summary.profit_margin).toFixed(1)}%` : '--', icon: RiPercentLine, color: summary.profit_margin >= 0 ? 'emerald' : 'rose' },
  ];

  if (isLoading) return <PageSpinner />;

  return (
    <div className="space-y-6">
      <DateRangeFilter dateFrom={dateFrom} dateTo={dateTo} onFromChange={setDateFrom} onToChange={setDateTo}>
        <div className="w-40">
          <Select
            label="Group by"
            value={groupBy}
            onChange={(e) => setGroupBy(e.target.value)}
            options={[
              { value: 'daily', label: 'Daily' },
              { value: 'monthly', label: 'Monthly' },
              { value: 'yearly', label: 'Yearly' },
            ]}
          />
        </div>
        <div className="ml-auto">
          <ExportButtons reportType="financial" dateFrom={dateFrom} dateTo={dateTo} />
        </div>
      </DateRangeFilter>

      {/* Stat cards */}
      <div className="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-5">
        {stats.map((s) => <StatCard key={s.title} {...s} />)}
      </div>

      {/* Revenue vs Spend chart */}
      {timeline.length > 0 && (
        <Card>
          <CardHeader title="Revenue vs Meta Spend" subtitle="Financial performance over time" />
          <CardBody>
            <div className="h-80">
              <ResponsiveContainer width="100%" height="100%">
                <AreaChart data={timeline} margin={{ top: 8, right: 16, left: 0, bottom: 0 }}>
                  <defs>
                    <linearGradient id="gradDeposits" x1="0" y1="0" x2="0" y2="1">
                      <stop offset="5%" stopColor="#10b981" stopOpacity={0.2} />
                      <stop offset="95%" stopColor="#10b981" stopOpacity={0} />
                    </linearGradient>
                    <linearGradient id="gradSpending" x1="0" y1="0" x2="0" y2="1">
                      <stop offset="5%" stopColor="#3b82f6" stopOpacity={0.2} />
                      <stop offset="95%" stopColor="#3b82f6" stopOpacity={0} />
                    </linearGradient>
                    <linearGradient id="gradMeta" x1="0" y1="0" x2="0" y2="1">
                      <stop offset="5%" stopColor="#8b5cf6" stopOpacity={0.2} />
                      <stop offset="95%" stopColor="#8b5cf6" stopOpacity={0} />
                    </linearGradient>
                  </defs>
                  <CartesianGrid strokeDasharray="3 3" stroke="#f3f4f6" vertical={false} />
                  <XAxis dataKey="period" tick={{ fontSize: 12, fill: '#9ca3af' }} tickFormatter={(v) => groupBy === 'daily' ? dayjs(v).format('MMM D') : v} axisLine={false} tickLine={false} />
                  <YAxis tick={{ fontSize: 12, fill: '#9ca3af' }} tickFormatter={(v) => v >= 1000 ? `$${(v / 1000).toFixed(0)}k` : `$${v}`} axisLine={false} tickLine={false} />
                  <Tooltip content={<CustomTooltip formatter={formatMoney} />} />
                  <Legend />
                  <Area type="monotone" dataKey="deposits" stroke="#10b981" fill="url(#gradDeposits)" strokeWidth={2} name="Deposits" />
                  <Area type="monotone" dataKey="spending" stroke="#3b82f6" fill="url(#gradSpending)" strokeWidth={2} name="Spending" />
                  <Area type="monotone" dataKey="meta_spend" stroke="#8b5cf6" fill="url(#gradMeta)" strokeWidth={2} name="Meta Spend" />
                </AreaChart>
              </ResponsiveContainer>
            </div>
          </CardBody>
        </Card>
      )}

      {/* Profit timeline */}
      {timeline.length > 0 && (
        <Card>
          <CardHeader title="Profit Over Time" subtitle="Revenue minus Meta cost" />
          <CardBody>
            <div className="h-64">
              <ResponsiveContainer width="100%" height="100%">
                <BarChart data={timeline} margin={{ top: 8, right: 16, left: 0, bottom: 0 }}>
                  <CartesianGrid strokeDasharray="3 3" stroke="#f3f4f6" vertical={false} />
                  <XAxis dataKey="period" tick={{ fontSize: 12, fill: '#9ca3af' }} tickFormatter={(v) => groupBy === 'daily' ? dayjs(v).format('MMM D') : v} axisLine={false} tickLine={false} />
                  <YAxis tick={{ fontSize: 12, fill: '#9ca3af' }} tickFormatter={(v) => v >= 1000 ? `$${(v / 1000).toFixed(0)}k` : `$${v}`} axisLine={false} tickLine={false} />
                  <Tooltip content={<CustomTooltip formatter={formatMoney} />} />
                  <Bar dataKey="profit" name="Profit" radius={[6, 6, 0, 0]} maxBarSize={40}>
                    {timeline.map((entry, idx) => (
                      <Cell key={idx} fill={entry.profit >= 0 ? '#10b981' : '#ef4444'} />
                    ))}
                  </Bar>
                </BarChart>
              </ResponsiveContainer>
            </div>
          </CardBody>
        </Card>
      )}

      {/* Breakdown table */}
      {breakdown.length > 0 && (
        <Card>
          <CardHeader title="Financial Breakdown" />
          <CardBody className="p-0">
            <Table>
              <Thead>
                <Tr><Th>Category</Th><Th>Amount</Th><Th>Count</Th><Th>Average</Th></Tr>
              </Thead>
              <Tbody>
                {breakdown.map((row, i) => (
                  <Tr key={i}>
                    <Td className="font-medium text-gray-800">{row.category}</Td>
                    <Td className="font-semibold">{formatMoney(row.amount)}</Td>
                    <Td>{row.count ?? '--'}</Td>
                    <Td>{row.average ? formatMoney(row.average) : '--'}</Td>
                  </Tr>
                ))}
              </Tbody>
            </Table>
          </CardBody>
        </Card>
      )}
    </div>
  );
}

// ━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━
//  2. CAMPAIGNS TAB
// ━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━

function CampaignsTab() {
  const [dateFrom, setDateFrom] = useState(dayjs().subtract(30, 'day').format('YYYY-MM-DD'));
  const [dateTo, setDateTo] = useState(dayjs().format('YYYY-MM-DD'));
  const [groupBy, setGroupBy] = useState('overall');
  const [statusFilter, setStatusFilter] = useState('');

  const { data, isLoading } = useQuery({
    queryKey: ['reports', 'campaigns', dateFrom, dateTo, groupBy, statusFilter],
    queryFn: () => reports.getCampaignReport({
      date_from: dateFrom, date_to: dateTo, group_by: groupBy,
      ...(statusFilter && { status: statusFilter }),
    }),
  });

  const summary = data?.summary ?? {};
  const statusBreakdown = data?.status_breakdown ?? {};
  const grouped = data?.grouped ?? [];
  const topCampaigns = data?.top_campaigns ?? [];

  const stats = [
    { title: 'Total Campaigns', value: formatNumber(summary.total_campaigns), icon: RiMegaphoneLine, color: 'blue' },
    { title: 'Active', value: formatNumber(summary.active_campaigns), icon: RiCheckLine, color: 'emerald' },
    { title: 'Total Impressions', value: formatNumber(summary.total_impressions), icon: RiEyeLine, color: 'violet' },
    { title: 'Total Clicks', value: formatNumber(summary.total_clicks), icon: RiCursorLine, color: 'amber' },
    { title: 'Total Spend', value: formatMoney(summary.total_spend), icon: RiMetaLine, color: 'rose' },
    { title: 'Avg CTR', value: summary.avg_ctr != null ? `${summary.avg_ctr}%` : '--', icon: RiPercentLine, color: 'cyan' },
  ];

  // Pie chart data
  const pieData = Object.entries(statusBreakdown).map(([name, value]) => ({ name, value }));

  if (isLoading) return <PageSpinner />;

  return (
    <div className="space-y-6">
      <DateRangeFilter dateFrom={dateFrom} dateTo={dateTo} onFromChange={setDateFrom} onToChange={setDateTo}>
        <div className="w-40">
          <Select
            label="Group by"
            value={groupBy}
            onChange={(e) => setGroupBy(e.target.value)}
            options={[
              { value: 'overall', label: 'Overall' },
              { value: 'type', label: 'Campaign Type' },
              { value: 'customer', label: 'Customer' },
              { value: 'date', label: 'Date' },
            ]}
          />
        </div>
        <div className="w-40">
          <Select
            label="Status"
            value={statusFilter}
            onChange={(e) => setStatusFilter(e.target.value)}
            options={[
              { value: '', label: 'All' },
              { value: 'active', label: 'Active' },
              { value: 'completed', label: 'Completed' },
              { value: 'paused', label: 'Paused' },
              { value: 'pending_approval', label: 'Pending' },
            ]}
          />
        </div>
        <div className="ml-auto">
          <ExportButtons reportType="campaigns" dateFrom={dateFrom} dateTo={dateTo} />
        </div>
      </DateRangeFilter>

      {/* Stats */}
      <div className="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-6">
        {stats.map((s) => <StatCard key={s.title} {...s} />)}
      </div>

      {/* Status pie + KPIs row */}
      <div className="grid grid-cols-1 gap-6 lg:grid-cols-2">
        {/* Status breakdown pie */}
        {pieData.length > 0 && (
          <Card>
            <CardHeader title="Campaign Status Distribution" />
            <CardBody>
              <div className="h-72">
                <ResponsiveContainer width="100%" height="100%">
                  <PieChart>
                    <Pie data={pieData} cx="50%" cy="50%" outerRadius={100} innerRadius={50} dataKey="value" label={({ name, percent }) => `${name} (${(percent * 100).toFixed(0)}%)`}>
                      {pieData.map((_, i) => <Cell key={i} fill={PIE_COLORS[i % PIE_COLORS.length]} />)}
                    </Pie>
                    <Tooltip />
                  </PieChart>
                </ResponsiveContainer>
              </div>
            </CardBody>
          </Card>
        )}

        {/* KPI cards */}
        <Card>
          <CardHeader title="Performance KPIs" />
          <CardBody>
            <div className="grid grid-cols-2 gap-4">
              <MiniStat icon={RiCursorLine} label="Avg CPC" value={summary.avg_cpc != null ? `$${summary.avg_cpc}` : '--'} />
              <MiniStat icon={RiEyeLine} label="Avg CPM" value={summary.avg_cpm != null ? `$${summary.avg_cpm}` : '--'} />
              <MiniStat icon={RiHandCoinLine} label="Cost/Conversion" value={summary.cost_per_conversion ? `$${summary.cost_per_conversion}` : '--'} />
              <MiniStat icon={RiExchangeDollarLine} label="Conversions" value={formatNumber(summary.total_conversions)} />
              <MiniStat icon={RiBarChartLine} label="Total Reach" value={formatNumber(summary.total_reach)} />
              <MiniStat icon={RiMegaphoneLine} label="Messages" value={formatNumber(summary.total_messages)} />
            </div>
          </CardBody>
        </Card>
      </div>

      {/* Grouped performance */}
      {grouped.length > 0 && (
        <Card>
          <CardHeader title={`Performance by ${groupBy === 'type' ? 'Campaign Type' : groupBy === 'customer' ? 'Customer' : 'Date'}`} />
          <CardBody className="p-0">
            <Table>
              <Thead>
                <Tr>
                  <Th>{groupBy === 'date' ? 'Date' : 'Name'}</Th>
                  <Th>Campaigns</Th>
                  <Th>Impressions</Th>
                  <Th>Clicks</Th>
                  <Th>Spend</Th>
                  <Th>Conversions</Th>
                </Tr>
              </Thead>
              <Tbody>
                {grouped.map((row, i) => (
                  <Tr key={i}>
                    <Td className="font-medium text-gray-800">{groupBy === 'date' ? formatDate(row.group_name) : row.group_name}</Td>
                    <Td>{row.campaign_count}</Td>
                    <Td>{formatNumber(row.impressions)}</Td>
                    <Td>{formatNumber(row.clicks)}</Td>
                    <Td className="font-semibold">{formatMoney(row.spend)}</Td>
                    <Td>{formatNumber(row.conversions)}</Td>
                  </Tr>
                ))}
              </Tbody>
            </Table>
          </CardBody>
        </Card>
      )}

      {/* Grouped bar chart */}
      {grouped.length > 0 && groupBy !== 'overall' && (
        <Card>
          <CardHeader title="Performance Comparison" />
          <CardBody>
            <div className="h-72">
              <ResponsiveContainer width="100%" height="100%">
                <BarChart data={grouped} margin={{ top: 8, right: 16, left: 0, bottom: 0 }}>
                  <CartesianGrid strokeDasharray="3 3" stroke="#f3f4f6" vertical={false} />
                  <XAxis dataKey="group_name" tick={{ fontSize: 11, fill: '#9ca3af' }} axisLine={false} tickLine={false} tickFormatter={(v) => groupBy === 'date' ? dayjs(v).format('MMM D') : v.length > 15 ? v.slice(0, 15) + '...' : v} />
                  <YAxis tick={{ fontSize: 12, fill: '#9ca3af' }} axisLine={false} tickLine={false} />
                  <Tooltip />
                  <Legend />
                  <Bar dataKey="clicks" fill="#3b82f6" name="Clicks" radius={[4, 4, 0, 0]} maxBarSize={32} />
                  <Bar dataKey="conversions" fill="#10b981" name="Conversions" radius={[4, 4, 0, 0]} maxBarSize={32} />
                </BarChart>
              </ResponsiveContainer>
            </div>
          </CardBody>
        </Card>
      )}

      {/* Top campaigns */}
      {topCampaigns.length > 0 && (
        <Card>
          <CardHeader title="Top Campaigns by Spend" />
          <CardBody className="p-0">
            <Table>
              <Thead>
                <Tr>
                  <Th>Campaign</Th>
                  <Th>Customer</Th>
                  <Th>Type</Th>
                  <Th>Status</Th>
                  <Th>Budget</Th>
                  <Th>Spend</Th>
                  <Th>Clicks</Th>
                  <Th>Impressions</Th>
                </Tr>
              </Thead>
              <Tbody>
                {topCampaigns.map((c) => (
                  <Tr key={c.id}>
                    <Td className="max-w-[200px] truncate font-medium text-gray-800">{c.name}</Td>
                    <Td className="text-gray-500">{c.customer}</Td>
                    <Td><Badge variant="info">{c.type}</Badge></Td>
                    <Td><Badge variant={c.status === 'active' ? 'success' : c.status === 'completed' ? 'info' : 'default'}>{c.status}</Badge></Td>
                    <Td>{formatMoney(c.budget)}</Td>
                    <Td className="font-semibold">{formatMoney(c.spend)}</Td>
                    <Td>{formatNumber(c.clicks)}</Td>
                    <Td>{formatNumber(c.impressions)}</Td>
                  </Tr>
                ))}
              </Tbody>
            </Table>
          </CardBody>
        </Card>
      )}
    </div>
  );
}

// ━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━
//  3. CUSTOMERS TAB
// ━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━

function CustomersTab() {
  const [dateFrom, setDateFrom] = useState(dayjs().subtract(30, 'day').format('YYYY-MM-DD'));
  const [dateTo, setDateTo] = useState(dayjs().format('YYYY-MM-DD'));
  const [sort, setSort] = useState('spending');

  const { data, isLoading } = useQuery({
    queryKey: ['reports', 'customers', dateFrom, dateTo, sort],
    queryFn: () => reports.getCustomerReport({ date_from: dateFrom, date_to: dateTo, sort }),
  });

  const summary = data?.summary ?? {};
  const topCustomers = data?.top_customers ?? [];
  const lowBalance = data?.low_balance ?? [];
  const activityTimeline = data?.activity_timeline ?? [];

  const stats = [
    { title: 'Total Customers', value: formatNumber(summary.total_customers), icon: RiGroupLine, color: 'blue' },
    { title: 'Active', value: formatNumber(summary.active_customers), icon: RiCheckLine, color: 'emerald' },
    { title: 'Dormant (30d+)', value: formatNumber(summary.dormant_customers), icon: RiZzzLine, color: 'rose' },
    { title: 'Low Balance', value: formatNumber(summary.low_balance_count), icon: RiAlertLine, color: 'amber' },
    { title: 'Total Balance', value: formatMoney(summary.total_balance), icon: RiWallet3Line, color: 'violet' },
    { title: 'Avg Balance', value: formatMoney(summary.avg_balance), icon: RiExchangeDollarLine, color: 'cyan' },
  ];

  if (isLoading) return <PageSpinner />;

  return (
    <div className="space-y-6">
      <DateRangeFilter dateFrom={dateFrom} dateTo={dateTo} onFromChange={setDateFrom} onToChange={setDateTo}>
        <div className="w-44">
          <Select
            label="Sort by"
            value={sort}
            onChange={(e) => setSort(e.target.value)}
            options={[
              { value: 'spending', label: 'Top Spending' },
              { value: 'balance', label: 'Highest Balance' },
              { value: 'campaigns', label: 'Most Campaigns' },
            ]}
          />
        </div>
        <div className="ml-auto">
          <ExportButtons reportType="customers" dateFrom={dateFrom} dateTo={dateTo} />
        </div>
      </DateRangeFilter>

      {/* Stats */}
      <div className="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-6">
        {stats.map((s) => <StatCard key={s.title} {...s} />)}
      </div>

      {/* Customer activity chart */}
      {activityTimeline.length > 0 && (
        <Card>
          <CardHeader title="Customer Activity" subtitle="Daily active customers & spending" />
          <CardBody>
            <div className="h-64">
              <ResponsiveContainer width="100%" height="100%">
                <BarChart data={activityTimeline} margin={{ top: 8, right: 16, left: 0, bottom: 0 }}>
                  <CartesianGrid strokeDasharray="3 3" stroke="#f3f4f6" vertical={false} />
                  <XAxis dataKey="date" tick={{ fontSize: 12, fill: '#9ca3af' }} tickFormatter={(v) => dayjs(v).format('MMM D')} axisLine={false} tickLine={false} />
                  <YAxis yAxisId="left" tick={{ fontSize: 12, fill: '#9ca3af' }} axisLine={false} tickLine={false} />
                  <YAxis yAxisId="right" orientation="right" tick={{ fontSize: 12, fill: '#9ca3af' }} axisLine={false} tickLine={false} tickFormatter={(v) => `$${v >= 1000 ? (v / 1000).toFixed(0) + 'k' : v}`} />
                  <Tooltip />
                  <Legend />
                  <Bar yAxisId="left" dataKey="active_customers" fill="#3b82f6" name="Active Customers" radius={[4, 4, 0, 0]} maxBarSize={28} />
                  <Bar yAxisId="right" dataKey="total_spent" fill="#f59e0b" name="Total Spent" radius={[4, 4, 0, 0]} maxBarSize={28} />
                </BarChart>
              </ResponsiveContainer>
            </div>
          </CardBody>
        </Card>
      )}

      {/* Top customers table */}
      {topCustomers.length > 0 && (
        <Card>
          <CardHeader title={`Top Customers by ${sort === 'balance' ? 'Balance' : sort === 'campaigns' ? 'Campaigns' : 'Spending'}`} />
          <CardBody className="p-0">
            <Table>
              <Thead>
                <Tr>
                  <Th>#</Th>
                  <Th>Customer</Th>
                  <Th>Status</Th>
                  <Th>Balance</Th>
                  <Th>Deposited</Th>
                  <Th>Spent</Th>
                  <Th>Campaigns</Th>
                  <Th>Last Login</Th>
                </Tr>
              </Thead>
              <Tbody>
                {topCustomers.map((c, i) => (
                  <Tr key={c.id}>
                    <Td className="text-gray-400">{i + 1}</Td>
                    <Td>
                      <div>
                        <p className="font-medium text-gray-800">{c.name}</p>
                        <p className="text-xs text-gray-400">{c.email}</p>
                      </div>
                    </Td>
                    <Td><Badge variant={c.status === 'active' ? 'success' : 'danger'}>{c.status}</Badge></Td>
                    <Td className={cn('font-semibold', c.balance <= 0 ? 'text-red-500' : '')}>{formatMoney(c.balance)}</Td>
                    <Td>{formatMoney(c.total_deposited)}</Td>
                    <Td>{formatMoney(c.total_spent)}</Td>
                    <Td>
                      <span className="font-semibold">{c.total_campaigns}</span>
                      {c.active_campaigns > 0 && <span className="ml-1 text-xs text-emerald-500">({c.active_campaigns} active)</span>}
                    </Td>
                    <Td className="text-gray-500">{c.last_login ? formatDate(c.last_login) : 'Never'}</Td>
                  </Tr>
                ))}
              </Tbody>
            </Table>
          </CardBody>
        </Card>
      )}

      {/* Low balance alerts */}
      {lowBalance.length > 0 && (
        <Card>
          <CardHeader
            title="Low Balance Alerts"
            subtitle={`${lowBalance.length} customers with balance under $50`}
          />
          <CardBody className="p-0">
            <Table>
              <Thead>
                <Tr><Th>Customer</Th><Th>Email</Th><Th>Balance</Th><Th>Active Campaigns</Th></Tr>
              </Thead>
              <Tbody>
                {lowBalance.map((c) => (
                  <Tr key={c.id}>
                    <Td className="font-medium text-gray-800">{c.name}</Td>
                    <Td className="text-gray-500">{c.email}</Td>
                    <Td className="font-semibold text-amber-600">{formatMoney(c.balance)}</Td>
                    <Td>
                      <Badge variant={c.active_campaigns > 0 ? 'warning' : 'default'}>{c.active_campaigns}</Badge>
                    </Td>
                  </Tr>
                ))}
              </Tbody>
            </Table>
          </CardBody>
        </Card>
      )}
    </div>
  );
}

// ━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━
//  4. EMPLOYEES TAB
// ━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━

function EmployeesTab() {
  const [dateFrom, setDateFrom] = useState(dayjs().subtract(30, 'day').format('YYYY-MM-DD'));
  const [dateTo, setDateTo] = useState(dayjs().format('YYYY-MM-DD'));
  const [selectedEmployee, setSelectedEmployee] = useState(null);

  const { data, isLoading } = useQuery({
    queryKey: ['reports', 'employees', dateFrom, dateTo],
    queryFn: () => reports.getEmployeeReport({ date_from: dateFrom, date_to: dateTo }),
  });

  const summary = data?.summary ?? {};
  const employees = data?.employees ?? [];

  const stats = [
    { title: 'Total Employees', value: formatNumber(summary.total_employees), icon: RiTeamLine, color: 'blue' },
    { title: 'Campaigns Reviewed', value: formatNumber(summary.total_campaigns_reviewed), icon: RiFileChartLine, color: 'amber' },
    { title: 'Approved', value: formatNumber(summary.total_approved), icon: RiCheckLine, color: 'emerald' },
    { title: 'Rejected', value: formatNumber(summary.total_rejected), icon: RiCloseLine, color: 'rose' },
    { title: 'Approval Rate', value: summary.overall_approval_rate != null ? `${summary.overall_approval_rate}%` : '--', icon: RiPercentLine, color: 'violet' },
    { title: 'Hours Logged', value: summary.total_hours_logged != null ? `${summary.total_hours_logged}h` : '--', icon: RiTimeLine, color: 'cyan' },
  ];

  if (isLoading) return <PageSpinner />;

  return (
    <div className="space-y-6">
      <DateRangeFilter dateFrom={dateFrom} dateTo={dateTo} onFromChange={setDateFrom} onToChange={setDateTo}>
        <div className="ml-auto">
          <ExportButtons reportType="employees" dateFrom={dateFrom} dateTo={dateTo} />
        </div>
      </DateRangeFilter>

      {/* Stats */}
      <div className="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-6">
        {stats.map((s) => <StatCard key={s.title} {...s} />)}
      </div>

      {/* Employee cards */}
      {employees.length === 0 ? (
        <EmptyState icon={RiTeamLine} title="No employee data" subtitle="No activity found for the selected period" />
      ) : (
        <div className="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
          {employees.map((emp) => (
            <EmployeeCard key={emp.id} employee={emp} onClick={() => setSelectedEmployee(emp)} />
          ))}
        </div>
      )}

      {/* Employee detail table */}
      {employees.length > 0 && (
        <Card>
          <CardHeader title="Employee Performance Comparison" />
          <CardBody className="p-0">
            <Table>
              <Thead>
                <Tr>
                  <Th>Employee</Th>
                  <Th>Role</Th>
                  <Th>Reviewed</Th>
                  <Th>Approved</Th>
                  <Th>Rejected</Th>
                  <Th>Rate</Th>
                  <Th>Logins</Th>
                  <Th>Hours</Th>
                  <Th>Actions</Th>
                </Tr>
              </Thead>
              <Tbody>
                {employees.map((emp) => (
                  <Tr key={emp.id}>
                    <Td className="font-medium text-gray-800">{emp.name}</Td>
                    <Td><Badge variant="info">{emp.role}</Badge></Td>
                    <Td>{emp.campaigns_reviewed}</Td>
                    <Td className="text-emerald-600 font-semibold">{emp.campaigns_approved}</Td>
                    <Td className="text-red-500">{emp.campaigns_rejected}</Td>
                    <Td><Badge variant={emp.approval_rate >= 80 ? 'success' : emp.approval_rate >= 50 ? 'warning' : 'danger'}>{emp.approval_rate}%</Badge></Td>
                    <Td>{emp.login_count}</Td>
                    <Td>{emp.total_hours}h</Td>
                    <Td>{emp.total_actions}</Td>
                  </Tr>
                ))}
              </Tbody>
            </Table>
          </CardBody>
        </Card>
      )}

      {/* Employee logs modal */}
      {selectedEmployee && (
        <EmployeeLogsModal employee={selectedEmployee} onClose={() => setSelectedEmployee(null)} />
      )}
    </div>
  );
}

function EmployeeCard({ employee, onClick }) {
  const emp = employee;
  return (
    <button
      onClick={onClick}
      className="w-full rounded-2xl border border-gray-100 bg-white p-5 text-left shadow-sm transition-all hover:-translate-y-0.5 hover:shadow-md"
    >
      <div className="flex items-start gap-4">
        <div className="flex h-12 w-12 flex-shrink-0 items-center justify-center rounded-xl bg-gradient-to-br from-blue-400 to-blue-600 text-sm font-bold text-white">
          {(emp.name || '?').split(' ').map((w) => w[0]).join('').toUpperCase().slice(0, 2)}
        </div>
        <div className="min-w-0 flex-1">
          <p className="truncate font-semibold text-gray-800">{emp.name}</p>
          <p className="text-xs text-gray-400">{emp.role}</p>
        </div>
        {emp.approval_rate != null && (
          <Badge variant={emp.approval_rate >= 80 ? 'success' : 'warning'}>{emp.approval_rate}%</Badge>
        )}
      </div>

      <div className="mt-4 grid grid-cols-2 gap-3">
        <MiniStat icon={RiFileChartLine} label="Reviewed" value={emp.campaigns_reviewed} />
        <MiniStat icon={RiCheckLine} label="Approved" value={emp.campaigns_approved} />
        <MiniStat icon={RiLoginCircleLine} label="Logins" value={emp.login_count} />
        <MiniStat icon={RiTimeLine} label="Hours" value={emp.total_hours != null ? `${emp.total_hours}h` : '--'} />
      </div>
    </button>
  );
}

function EmployeeLogsModal({ employee, onClose }) {
  const { data, isLoading } = useQuery({
    queryKey: ['reports', 'employee-logs', employee.id],
    queryFn: () => reports.getEmployeeLogs(employee.id),
    enabled: !!employee.id,
  });

  const logs = Array.isArray(data) ? data : (data?.data ?? []);

  return (
    <Modal open onClose={onClose} title={`Activity Logs — ${employee.name}`} size="lg">
      {isLoading ? (
        <PageSpinner />
      ) : logs.length === 0 ? (
        <EmptyState title="No logs found" subtitle="No detailed activity records available" className="py-8" />
      ) : (
        <div className="max-h-96 overflow-y-auto">
          <Table>
            <Thead>
              <Tr><Th>Action</Th><Th>IP Address</Th><Th>Duration</Th><Th>Date & Time</Th></Tr>
            </Thead>
            <Tbody>
              {logs.map((log, i) => (
                <Tr key={log.id ?? i}>
                  <Td>
                    <Badge variant={log.action === 'login' ? 'success' : log.action === 'logout' ? 'info' : 'default'}>
                      {log.action}
                    </Badge>
                  </Td>
                  <Td className="text-gray-500">{log.ip_address ?? '--'}</Td>
                  <Td className="text-gray-500">{log.session_duration_minutes ? `${log.session_duration_minutes}m` : '--'}</Td>
                  <Td className="text-gray-500">{formatDateTime(log.created_at ?? log.logged_in_at)}</Td>
                </Tr>
              ))}
            </Tbody>
          </Table>
        </div>
      )}
    </Modal>
  );
}

// ━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━
//  5. ACCOUNTANT TAB
// ━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━

function AccountantTab() {
  const [dateFrom, setDateFrom] = useState(dayjs().subtract(30, 'day').format('YYYY-MM-DD'));
  const [dateTo, setDateTo] = useState(dayjs().format('YYYY-MM-DD'));

  const { data, isLoading } = useQuery({
    queryKey: ['reports', 'accountant', dateFrom, dateTo],
    queryFn: () => reports.getAccountantReport({ date_from: dateFrom, date_to: dateTo }),
  });

  const rcpt = data?.receipts ?? {};
  const topups = data?.topups ?? {};
  const timeline = data?.timeline ?? [];
  const topUploaders = data?.top_uploaders ?? [];
  const auditLog = data?.audit_log ?? [];

  const stats = [
    { title: 'Total Receipts', value: formatNumber(rcpt.total), icon: RiFileList3Line, color: 'blue' },
    { title: 'Pending', value: formatNumber(rcpt.pending), icon: RiTimeLine, color: 'amber' },
    { title: 'Approved', value: formatNumber(rcpt.approved), icon: RiCheckLine, color: 'emerald' },
    { title: 'Rejected', value: formatNumber(rcpt.rejected), icon: RiCloseLine, color: 'rose' },
    { title: 'Approved Amount', value: formatMoney(rcpt.approved_amount), icon: RiMoneyDollarCircleLine, color: 'emerald' },
    { title: 'Approval Rate', value: rcpt.approval_rate != null ? `${rcpt.approval_rate}%` : '--', icon: RiPercentLine, color: 'violet' },
  ];

  // Pie data
  const receiptPie = [
    { name: 'Approved', value: rcpt.approved || 0 },
    { name: 'Pending', value: rcpt.pending || 0 },
    { name: 'Rejected', value: rcpt.rejected || 0 },
  ].filter((d) => d.value > 0);

  if (isLoading) return <PageSpinner />;

  return (
    <div className="space-y-6">
      <DateRangeFilter dateFrom={dateFrom} dateTo={dateTo} onFromChange={setDateFrom} onToChange={setDateTo}>
        <div className="ml-auto">
          <ExportButtons reportType="receipts" dateFrom={dateFrom} dateTo={dateTo} />
        </div>
      </DateRangeFilter>

      {/* Stats */}
      <div className="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-6">
        {stats.map((s) => <StatCard key={s.title} {...s} />)}
      </div>

      {/* Top-up summary */}
      <div className="grid grid-cols-1 gap-4 lg:grid-cols-3">
        <Card>
          <CardBody>
            <div className="text-center">
              <p className="text-sm font-medium text-gray-500">Processed Top-ups</p>
              <p className="mt-1 text-3xl font-bold text-gray-800">{formatNumber(topups.count)}</p>
            </div>
          </CardBody>
        </Card>
        <Card>
          <CardBody>
            <div className="text-center">
              <p className="text-sm font-medium text-gray-500">Total Top-up Amount</p>
              <p className="mt-1 text-3xl font-bold text-emerald-600">{formatMoney(topups.total)}</p>
            </div>
          </CardBody>
        </Card>
        <Card>
          <CardBody>
            <div className="text-center">
              <p className="text-sm font-medium text-gray-500">Average Top-up</p>
              <p className="mt-1 text-3xl font-bold text-blue-600">{formatMoney(topups.average)}</p>
            </div>
          </CardBody>
        </Card>
      </div>

      {/* Pie + timeline row */}
      <div className="grid grid-cols-1 gap-6 lg:grid-cols-2">
        {receiptPie.length > 0 && (
          <Card>
            <CardHeader title="Receipt Status Distribution" />
            <CardBody>
              <div className="h-64">
                <ResponsiveContainer width="100%" height="100%">
                  <PieChart>
                    <Pie data={receiptPie} cx="50%" cy="50%" outerRadius={90} innerRadius={45} dataKey="value" label={({ name, percent }) => `${name} (${(percent * 100).toFixed(0)}%)`}>
                      <Cell fill="#10b981" />
                      <Cell fill="#f59e0b" />
                      <Cell fill="#ef4444" />
                    </Pie>
                    <Tooltip />
                  </PieChart>
                </ResponsiveContainer>
              </div>
            </CardBody>
          </Card>
        )}

        {timeline.length > 0 && (
          <Card>
            <CardHeader title="Receipt Activity" subtitle="Daily receipt processing" />
            <CardBody>
              <div className="h-64">
                <ResponsiveContainer width="100%" height="100%">
                  <BarChart data={timeline} margin={{ top: 8, right: 16, left: 0, bottom: 0 }}>
                    <CartesianGrid strokeDasharray="3 3" stroke="#f3f4f6" vertical={false} />
                    <XAxis dataKey="date" tick={{ fontSize: 11, fill: '#9ca3af' }} tickFormatter={(v) => dayjs(v).format('MMM D')} axisLine={false} tickLine={false} />
                    <YAxis tick={{ fontSize: 12, fill: '#9ca3af' }} axisLine={false} tickLine={false} />
                    <Tooltip />
                    <Legend />
                    <Bar dataKey="approved" fill="#10b981" name="Approved" radius={[4, 4, 0, 0]} maxBarSize={24} stackId="a" />
                    <Bar dataKey="rejected" fill="#ef4444" name="Rejected" radius={[4, 4, 0, 0]} maxBarSize={24} stackId="a" />
                  </BarChart>
                </ResponsiveContainer>
              </div>
            </CardBody>
          </Card>
        )}
      </div>

      {/* Top uploaders */}
      {topUploaders.length > 0 && (
        <Card>
          <CardHeader title="Top Receipt Uploaders" />
          <CardBody className="p-0">
            <Table>
              <Thead>
                <Tr><Th>Accountant</Th><Th>Receipts Uploaded</Th><Th>Total Amount</Th><Th>Approved</Th></Tr>
              </Thead>
              <Tbody>
                {topUploaders.map((u, i) => (
                  <Tr key={i}>
                    <Td className="font-medium text-gray-800">{u.name}</Td>
                    <Td>{u.receipts_uploaded}</Td>
                    <Td className="font-semibold">{formatMoney(u.total_amount)}</Td>
                    <Td><Badge variant="success">{u.approved_count}</Badge></Td>
                  </Tr>
                ))}
              </Tbody>
            </Table>
          </CardBody>
        </Card>
      )}

      {/* Audit log */}
      {auditLog.length > 0 && (
        <Card>
          <CardHeader title="Financial Audit Log" subtitle="Recent financial actions" />
          <CardBody className="p-0">
            <div className="max-h-80 overflow-y-auto">
              <Table>
                <Thead>
                  <Tr><Th>Action</Th><Th>Performed By</Th><Th>Date</Th></Tr>
                </Thead>
                <Tbody>
                  {auditLog.map((log) => (
                    <Tr key={log.id}>
                      <Td>
                        <Badge variant={
                          log.action.includes('approved') ? 'success' :
                          log.action.includes('rejected') ? 'danger' : 'info'
                        }>
                          {log.action.replace(/\./g, ' ')}
                        </Badge>
                      </Td>
                      <Td className="text-gray-600">{log.user}</Td>
                      <Td className="text-gray-500">{formatDateTime(log.date)}</Td>
                    </Tr>
                  ))}
                </Tbody>
              </Table>
            </div>
          </CardBody>
        </Card>
      )}
    </div>
  );
}

// ━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━
//  MAIN PAGE
// ━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━

export default function ReportsPage() {
  const [tab, setTab] = useState('financial');

  const TabContent = useMemo(() => {
    switch (tab) {
      case 'financial': return FinancialTab;
      case 'campaigns': return CampaignsTab;
      case 'customers': return CustomersTab;
      case 'employees': return EmployeesTab;
      case 'accountant': return AccountantTab;
      default: return FinancialTab;
    }
  }, [tab]);

  return (
    <div className="space-y-6">
      {/* Header */}
      <div className="flex items-center justify-between">
        <div>
          <h1 className="text-2xl font-bold text-gray-800">Reports</h1>
          <p className="mt-1 text-sm text-gray-400">Comprehensive analytics and insights</p>
        </div>
      </div>

      {/* Tabs */}
      <div className="flex gap-1 overflow-x-auto rounded-xl bg-gray-100 p-1">
        {TABS.map((t) => {
          const Icon = t.icon;
          return (
            <button
              key={t.key}
              onClick={() => setTab(t.key)}
              className={cn(
                'flex items-center gap-2 whitespace-nowrap rounded-lg px-4 py-2 text-sm font-medium transition-all',
                tab === t.key
                  ? 'bg-white text-gray-800 shadow-sm'
                  : 'text-gray-500 hover:text-gray-700',
              )}
            >
              <Icon size={16} />
              {t.label}
            </button>
          );
        })}
      </div>

      {/* Tab content */}
      <TabContent />
    </div>
  );
}
