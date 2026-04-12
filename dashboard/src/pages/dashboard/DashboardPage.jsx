import { useNavigate } from 'react-router-dom';
import { useQuery } from '@tanstack/react-query';
import { motion } from 'framer-motion';
import {
  RiUserLine,
  RiMegaphoneLine,
  RiTimeLine,
  RiMoneyDollarCircleLine,
  RiFacebookLine,
  RiLineChartLine,
  RiArrowRightLine,
  RiAddLine,
  RiFileListLine,
  RiCheckboxCircleLine,
} from 'react-icons/ri';
import {
  BarChart,
  Bar,
  XAxis,
  YAxis,
  CartesianGrid,
  Tooltip,
  ResponsiveContainer,
  PieChart,
  Pie,
  Cell,
  Legend,
} from 'recharts';
import { dashboard } from '../../api/endpoints';
import StatCard from '../../components/ui/StatCard';
import { Card, CardHeader, CardBody } from '../../components/ui/Card';
import Button from '../../components/ui/Button';
import { Table, Thead, Tbody, Tr, Th, Td } from '../../components/ui/Table';
import { PageSpinner } from '../../components/ui/LoadingSpinner';
import { formatMoney, formatNumber } from '../../utils/helpers';

const PIE_COLORS = ['#10B981', '#F59E0B', '#6366F1', '#EF4444', '#8B5CF6', '#6B7280'];

const containerVariants = {
  hidden: { opacity: 0 },
  show: {
    opacity: 1,
    transition: { staggerChildren: 0.06 },
  },
};

const itemVariants = {
  hidden: { opacity: 0, y: 12 },
  show: { opacity: 1, y: 0, transition: { duration: 0.3 } },
};

export default function DashboardPage() {
  const navigate = useNavigate();

  const { data, isLoading } = useQuery({
    queryKey: ['dashboard'],
    queryFn: () => dashboard.getDashboard(),
  });

  if (isLoading) return <PageSpinner />;

  const d = data || {};
  const customers = d.customers || {};
  const camp = d.campaigns || {};
  const fin = d.finance || {};
  const topCustomers = d.top_customers || [];

  const estimatedProfit = fin.estimated_monthly_profit || 0;
  const profitPositive = estimatedProfit >= 0;

  // Chart data
  const revenueVsSpend = [
    { name: 'Revenue', value: fin.monthly_revenue || 0, fill: '#10B981' },
    { name: 'Meta Spend', value: fin.monthly_meta_spend || 0, fill: '#6366F1' },
  ];

  const campaignPieData = [
    { name: 'Active', value: camp.active || 0 },
    { name: 'Pending', value: camp.pending_approval || 0 },
    { name: 'Total Other', value: Math.max(0, (camp.total || 0) - (camp.active || 0) - (camp.pending_approval || 0)) },
  ].filter((s) => s.value > 0);

  return (
    <motion.div variants={containerVariants} initial="hidden" animate="show" className="space-y-6">
      {/* Stats Grid */}
      <div className="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
        <motion.div variants={itemVariants}>
          <StatCard
            title="Total Customers"
            value={formatNumber(customers.total || 0)}
            icon={RiUserLine}
            color="blue"
          />
        </motion.div>
        <motion.div variants={itemVariants}>
          <StatCard
            title="Active Campaigns"
            value={formatNumber(camp.active || 0)}
            icon={RiMegaphoneLine}
            color="emerald"
          />
        </motion.div>
        <motion.div variants={itemVariants}>
          <StatCard
            title="Pending Approval"
            value={formatNumber(camp.pending_approval || 0)}
            icon={RiTimeLine}
            color="amber"
          />
        </motion.div>
        <motion.div variants={itemVariants}>
          <StatCard
            title="Monthly Revenue"
            value={formatMoney(fin.monthly_revenue || 0)}
            icon={RiMoneyDollarCircleLine}
            color="emerald"
          />
        </motion.div>
        <motion.div variants={itemVariants}>
          <StatCard
            title="Meta Ad Spend"
            value={formatMoney(fin.monthly_meta_spend || 0)}
            icon={RiFacebookLine}
            color="violet"
          />
        </motion.div>
        <motion.div variants={itemVariants}>
          <StatCard
            title="Estimated Profit"
            value={formatMoney(estimatedProfit)}
            icon={RiLineChartLine}
            color={profitPositive ? 'emerald' : 'rose'}
          />
        </motion.div>
      </div>

      {/* Charts Row */}
      <div className="grid grid-cols-1 gap-6 lg:grid-cols-2">
        {/* Revenue vs Meta Spend */}
        <motion.div variants={itemVariants}>
          <Card>
            <CardHeader title="Revenue vs Meta Spend" subtitle="Current month comparison" />
            <CardBody className="h-72">
              <ResponsiveContainer width="100%" height="100%">
                <BarChart data={revenueVsSpend} barGap={12}>
                  <CartesianGrid strokeDasharray="3 3" stroke="#F3F4F6" />
                  <XAxis dataKey="name" tick={{ fontSize: 12, fill: '#9CA3AF' }} axisLine={false} tickLine={false} />
                  <YAxis
                    tick={{ fontSize: 12, fill: '#9CA3AF' }}
                    axisLine={false}
                    tickLine={false}
                    tickFormatter={(v) => `$${(v / 1000).toFixed(0)}k`}
                  />
                  <Tooltip
                    contentStyle={{
                      borderRadius: '12px',
                      border: '1px solid #F3F4F6',
                      boxShadow: '0 4px 12px rgba(0,0,0,0.08)',
                      fontSize: '13px',
                    }}
                    formatter={(value) => [formatMoney(value), '']}
                  />
                  <Bar dataKey="value" radius={[8, 8, 0, 0]} maxBarSize={60}>
                    {revenueVsSpend.map((entry, index) => (
                      <Cell key={index} fill={entry.fill} />
                    ))}
                  </Bar>
                </BarChart>
              </ResponsiveContainer>
            </CardBody>
          </Card>
        </motion.div>

        {/* Campaign Status Pie */}
        <motion.div variants={itemVariants}>
          <Card>
            <CardHeader title="Campaign Status" subtitle="Distribution overview" />
            <CardBody className="h-72">
              {campaignPieData.length > 0 ? (
                <ResponsiveContainer width="100%" height="100%">
                  <PieChart>
                    <Pie
                      data={campaignPieData}
                      cx="50%"
                      cy="45%"
                      innerRadius={55}
                      outerRadius={85}
                      paddingAngle={4}
                      dataKey="value"
                    >
                      {campaignPieData.map((entry, index) => (
                        <Cell key={index} fill={PIE_COLORS[index % PIE_COLORS.length]} />
                      ))}
                    </Pie>
                    <Tooltip
                      contentStyle={{
                        borderRadius: '12px',
                        border: '1px solid #F3F4F6',
                        boxShadow: '0 4px 12px rgba(0,0,0,0.08)',
                        fontSize: '13px',
                      }}
                    />
                    <Legend
                      verticalAlign="bottom"
                      iconType="circle"
                      iconSize={8}
                      wrapperStyle={{ fontSize: '12px', color: '#6B7280' }}
                    />
                  </PieChart>
                </ResponsiveContainer>
              ) : (
                <div className="flex h-full items-center justify-center text-sm text-gray-400">
                  No campaign data available
                </div>
              )}
            </CardBody>
          </Card>
        </motion.div>
      </div>

      {/* Bottom Row */}
      <div className="grid grid-cols-1 gap-6 lg:grid-cols-3">
        {/* Top Customers */}
        <motion.div variants={itemVariants} className="lg:col-span-2">
          <Card>
            <CardHeader
              title="Top Customers"
              subtitle="Highest spending accounts"
              action={
                <Button
                  variant="ghost"
                  size="sm"
                  iconRight={RiArrowRightLine}
                  onClick={() => navigate('/dashboard/users')}
                >
                  View All
                </Button>
              }
            />
            <Table>
              <Thead>
                <Tr>
                  <Th>Name</Th>
                  <Th>Email</Th>
                  <Th>Total Spent</Th>
                  <Th>Balance</Th>
                </Tr>
              </Thead>
              <Tbody>
                {topCustomers.length > 0 ? (
                  topCustomers.slice(0, 5).map((c) => (
                    <Tr key={c.id}>
                      <Td>
                        <span className="font-medium text-gray-800">{c.name}</span>
                      </Td>
                      <Td>
                        <span className="text-gray-500">{c.email}</span>
                      </Td>
                      <Td>
                        <span className="font-medium text-emerald-600">{formatMoney(c.total_spent)}</span>
                      </Td>
                      <Td>{formatMoney(c.balance)}</Td>
                    </Tr>
                  ))
                ) : (
                  <Tr>
                    <Td className="py-8 text-center text-gray-400" colSpan={4}>
                      No customer data yet
                    </Td>
                  </Tr>
                )}
              </Tbody>
            </Table>
          </Card>
        </motion.div>

        {/* Quick Actions */}
        <motion.div variants={itemVariants}>
          <Card>
            <CardHeader title="Quick Actions" />
            <CardBody className="space-y-3">
              <button
                onClick={() => navigate('/dashboard/campaigns?status=pending_approval')}
                className="flex w-full items-center gap-3 rounded-xl border border-gray-100 bg-gray-50/50 px-4 py-3 text-left transition hover:border-amber-200 hover:bg-amber-50/50"
              >
                <div className="flex h-9 w-9 flex-shrink-0 items-center justify-center rounded-lg bg-amber-100 text-amber-600">
                  <RiCheckboxCircleLine size={18} />
                </div>
                <div>
                  <p className="text-sm font-medium text-gray-700">Pending Campaigns</p>
                  <p className="text-xs text-gray-400">Review awaiting approval</p>
                </div>
              </button>

              <button
                onClick={() => navigate('/dashboard/receipts?status=pending')}
                className="flex w-full items-center gap-3 rounded-xl border border-gray-100 bg-gray-50/50 px-4 py-3 text-left transition hover:border-blue-200 hover:bg-blue-50/50"
              >
                <div className="flex h-9 w-9 flex-shrink-0 items-center justify-center rounded-lg bg-blue-100 text-blue-600">
                  <RiFileListLine size={18} />
                </div>
                <div>
                  <p className="text-sm font-medium text-gray-700">Pending Receipts</p>
                  <p className="text-xs text-gray-400">Verify deposit receipts</p>
                </div>
              </button>

              <button
                onClick={() => navigate('/dashboard/users?action=create')}
                className="flex w-full items-center gap-3 rounded-xl border border-gray-100 bg-gray-50/50 px-4 py-3 text-left transition hover:border-emerald-200 hover:bg-emerald-50/50"
              >
                <div className="flex h-9 w-9 flex-shrink-0 items-center justify-center rounded-lg bg-emerald-100 text-emerald-600">
                  <RiAddLine size={18} />
                </div>
                <div>
                  <p className="text-sm font-medium text-gray-700">Add New User</p>
                  <p className="text-xs text-gray-400">Create a new account</p>
                </div>
              </button>
            </CardBody>
          </Card>
        </motion.div>
      </div>
    </motion.div>
  );
}
