import { useState, useEffect, useCallback } from 'react';
import { useQuery, useMutation, useQueryClient } from '@tanstack/react-query';
import { useForm } from 'react-hook-form';
import toast from 'react-hot-toast';
import {
  RiSettings4Line,
  RiSaveLine,
  RiEditLine,
  RiCheckLine,
  RiCloseLine,
  RiPriceTag3Line,
  RiToggleLine,
  RiToggleFill,
} from 'react-icons/ri';
import { settings } from '../../api/endpoints';
import { Card, CardHeader, CardBody } from '../../components/ui/Card';
import { Table, Thead, Tbody, Tr, Th, Td } from '../../components/ui/Table';
import Button from '../../components/ui/Button';
import Input from '../../components/ui/Input';
import Modal from '../../components/ui/Modal';
import EmptyState from '../../components/ui/EmptyState';
import { PageSpinner } from '../../components/ui/LoadingSpinner';
import { cn } from '../../utils/helpers';

// ── Setting field type → input type mapping ──
function getInputType(setting) {
  const t = (setting.type || '').toLowerCase();
  if (t === 'number' || t === 'integer' || t === 'float') return 'number';
  if (t === 'boolean') return 'toggle';
  return 'text';
}

// ── Group labels ──
const GROUP_LABELS = {
  wallet: 'Wallet Settings',
  meta: 'Meta Integration',
  general: 'General',
};

function groupSettings(settingsList) {
  const groups = {};
  for (const s of settingsList) {
    const g = s.group || 'general';
    if (!groups[g]) groups[g] = [];
    groups[g].push(s);
  }
  return groups;
}

// ── System Settings Section ────────────────────────

function SystemSettingsSection() {
  const queryClient = useQueryClient();

  const { data, isLoading } = useQuery({
    queryKey: ['settings'],
    queryFn: settings.getSettings,
  });

  const settingsList = data?.settings ?? data?.data ?? data ?? [];
  const list = Array.isArray(settingsList) ? settingsList : [];

  const [formValues, setFormValues] = useState({});

  // Sync form values when data loads
  useEffect(() => {
    if (list.length > 0) {
      const vals = {};
      list.forEach((s) => {
        vals[s.key] = s.value;
      });
      setFormValues(vals);
    }
  }, [data]);

  const updateMutation = useMutation({
    mutationFn: (payload) => settings.updateSettings(payload),
    onSuccess: () => {
      toast.success('Settings saved successfully');
      queryClient.invalidateQueries({ queryKey: ['settings'] });
    },
    onError: (err) => toast.error(err.message || 'Failed to save settings'),
  });

  const handleChange = useCallback((key, value) => {
    setFormValues((prev) => ({ ...prev, [key]: value }));
  }, []);

  const handleSave = useCallback(() => {
    const payload = list.map((s) => ({
      key: s.key,
      value: formValues[s.key] ?? s.value,
      type: s.type || 'string',
    }));
    updateMutation.mutate({ settings: payload });
  }, [formValues, list, updateMutation]);

  if (isLoading) return <PageSpinner />;

  const groups = groupSettings(list);

  return (
    <Card>
      <CardHeader
        title="System Settings"
        subtitle="Configure system-wide parameters"
        action={
          <Button
            icon={RiSaveLine}
            size="sm"
            loading={updateMutation.isPending}
            onClick={handleSave}
          >
            Save Settings
          </Button>
        }
      />
      <CardBody>
        {list.length === 0 ? (
          <EmptyState
            icon={RiSettings4Line}
            title="No settings found"
            subtitle="Settings will appear here once configured"
          />
        ) : (
          <div className="space-y-8">
            {Object.entries(groups).map(([group, items]) => (
              <div key={group}>
                <h4 className="mb-4 text-sm font-semibold uppercase tracking-wider text-gray-400">
                  {GROUP_LABELS[group] || group}
                </h4>
                <div className="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
                  {items.map((s) => {
                    const inputType = getInputType(s);

                    if (inputType === 'toggle') {
                      const val =
                        formValues[s.key] === true ||
                        formValues[s.key] === 'true' ||
                        formValues[s.key] === '1' ||
                        formValues[s.key] === 1;
                      return (
                        <div
                          key={s.key}
                          className="flex items-center justify-between rounded-xl border border-gray-100 bg-gray-50/50 px-4 py-3"
                        >
                          <div>
                            <p className="text-sm font-medium text-gray-700">
                              {s.display_name || s.label || formatKey(s.key)}
                            </p>
                            {s.description && (
                              <p className="text-xs text-gray-400">{s.description}</p>
                            )}
                          </div>
                          <button
                            type="button"
                            onClick={() => handleChange(s.key, !val)}
                            className={cn(
                              'text-2xl transition',
                              val ? 'text-emerald-500' : 'text-gray-300',
                            )}
                          >
                            {val ? <RiToggleFill size={32} /> : <RiToggleLine size={32} />}
                          </button>
                        </div>
                      );
                    }

                    return (
                      <div key={s.key}>
                        <Input
                          label={s.display_name || s.label || formatKey(s.key)}
                          type={inputType}
                          step={inputType === 'number' ? 'any' : undefined}
                          value={formValues[s.key] ?? ''}
                          onChange={(e) => handleChange(s.key, e.target.value)}
                          placeholder={s.description || ''}
                        />
                        {s.description && (
                          <p className="mt-1 text-xs text-gray-400">{s.description}</p>
                        )}
                      </div>
                    );
                  })}
                </div>
              </div>
            ))}
          </div>
        )}
      </CardBody>
    </Card>
  );
}

// ── Campaign Types Section ─────────────────────────

function CampaignTypesSection() {
  const queryClient = useQueryClient();

  const { data, isLoading } = useQuery({
    queryKey: ['campaign-types'],
    queryFn: settings.getCampaignTypes,
  });

  const typesList = data?.data ?? data?.campaign_types ?? data ?? [];
  const list = Array.isArray(typesList) ? typesList : [];

  const [editModal, setEditModal] = useState({ open: false, type: null });

  const updateMutation = useMutation({
    mutationFn: ({ id, data: payload }) => settings.updateCampaignType(id, payload),
    onMutate: async ({ id, data: payload }) => {
      await queryClient.cancelQueries({ queryKey: ['campaign-types'] });
      const prev = queryClient.getQueryData(['campaign-types']);

      queryClient.setQueryData(['campaign-types'], (old) => {
        if (!old) return old;
        const updateList = (arr) =>
          arr.map((t) => (t.id === id ? { ...t, ...payload } : t));
        if (Array.isArray(old)) return updateList(old);
        if (old.data) return { ...old, data: updateList(old.data) };
        if (old.campaign_types) return { ...old, campaign_types: updateList(old.campaign_types) };
        return old;
      });

      return { prev };
    },
    onSuccess: () => {
      toast.success('Campaign type updated');
      setEditModal({ open: false, type: null });
      queryClient.invalidateQueries({ queryKey: ['campaign-types'] });
    },
    onError: (err, _, ctx) => {
      toast.error(err.message || 'Failed to update');
      if (ctx?.prev) queryClient.setQueryData(['campaign-types'], ctx.prev);
    },
  });

  if (isLoading) return <PageSpinner />;

  return (
    <Card>
      <CardHeader
        title="Campaign Types"
        subtitle="Manage campaign pricing and configuration"
      />
      <CardBody className="p-0">
        {list.length === 0 ? (
          <EmptyState
            icon={RiPriceTag3Line}
            title="No campaign types"
            subtitle="Campaign types will appear here once configured"
          />
        ) : (
          <Table>
            <Thead>
              <Tr>
                <Th>Name</Th>
                <Th>Display Name</Th>
                <Th>Metric</Th>
                <Th>Rate / $1</Th>
                <Th>Status</Th>
                <Th>Actions</Th>
              </Tr>
            </Thead>
            <Tbody>
              {list.map((ct) => (
                <Tr key={ct.id}>
                  <Td className="font-medium text-gray-800">{ct.name}</Td>
                  <Td>{ct.display_name || '--'}</Td>
                  <Td className="text-gray-500">{ct.metric || '--'}</Td>
                  <Td>
                    <span className="inline-flex items-center rounded-lg bg-amber-50 px-3 py-1 text-sm font-bold text-amber-700 ring-1 ring-inset ring-amber-200">
                      {ct.rate_per_dollar != null
                        ? Number(ct.rate_per_dollar).toLocaleString()
                        : '--'}
                    </span>
                  </Td>
                  <Td>
                    <span
                      className={cn(
                        'inline-flex items-center gap-1.5 rounded-full px-2.5 py-0.5 text-xs font-medium ring-1 ring-inset',
                        ct.is_active
                          ? 'bg-emerald-50 text-emerald-600 ring-emerald-200'
                          : 'bg-gray-50 text-gray-500 ring-gray-200',
                      )}
                    >
                      <span
                        className={cn(
                          'h-1.5 w-1.5 rounded-full',
                          ct.is_active ? 'bg-emerald-500' : 'bg-gray-400',
                        )}
                      />
                      {ct.is_active ? 'Active' : 'Inactive'}
                    </span>
                  </Td>
                  <Td>
                    <button
                      onClick={() => setEditModal({ open: true, type: ct })}
                      className="rounded-lg p-1.5 text-gray-400 transition hover:bg-blue-50 hover:text-blue-600"
                      title="Edit"
                    >
                      <RiEditLine size={18} />
                    </button>
                  </Td>
                </Tr>
              ))}
            </Tbody>
          </Table>
        )}
      </CardBody>

      {/* Edit modal */}
      {editModal.open && editModal.type && (
        <EditCampaignTypeModal
          campaignType={editModal.type}
          onClose={() => setEditModal({ open: false, type: null })}
          onSave={(id, payload) => updateMutation.mutate({ id, data: payload })}
          isLoading={updateMutation.isPending}
        />
      )}
    </Card>
  );
}

function EditCampaignTypeModal({ campaignType, onClose, onSave, isLoading }) {
  const {
    register,
    handleSubmit,
    formState: { errors },
    watch,
    setValue,
  } = useForm({
    defaultValues: {
      display_name: campaignType.display_name || '',
      description: campaignType.description || '',
      rate_per_dollar: campaignType.rate_per_dollar ?? '',
      is_active: !!campaignType.is_active,
    },
  });

  const isActive = watch('is_active');

  const onSubmit = (data) => {
    onSave(campaignType.id, {
      display_name: data.display_name,
      description: data.description,
      rate_per_dollar: Number(data.rate_per_dollar),
      is_active: data.is_active,
    });
  };

  return (
    <Modal
      open
      onClose={onClose}
      title={`Edit: ${campaignType.name}`}
      size="md"
      footer={
        <>
          <Button variant="ghost" size="sm" onClick={onClose}>
            Cancel
          </Button>
          <Button
            icon={RiSaveLine}
            size="sm"
            loading={isLoading}
            onClick={handleSubmit(onSubmit)}
          >
            Save Changes
          </Button>
        </>
      }
    >
      <form className="space-y-4" onSubmit={handleSubmit(onSubmit)}>
        <Input
          label="Display Name"
          error={errors.display_name?.message}
          {...register('display_name', { required: 'Display name is required' })}
        />

        <div>
          <label className="mb-1.5 block text-sm font-medium text-gray-700">
            Description
          </label>
          <textarea
            rows={2}
            className="w-full rounded-xl border border-gray-200 px-4 py-2.5 text-sm text-gray-700 placeholder-gray-400 transition-all duration-200 focus:border-accent focus:outline-none focus:ring-2 focus:ring-accent/20 hover:border-gray-300"
            {...register('description')}
          />
        </div>

        <div>
          <Input
            label="Rate per Dollar (1$ = X units)"
            type="number"
            step="any"
            error={errors.rate_per_dollar?.message}
            {...register('rate_per_dollar', {
              required: 'Rate is required',
              min: { value: 0, message: 'Must be positive' },
            })}
          />
          <p className="mt-1 text-xs text-gray-400">
            How many messages / impressions a customer gets per $1 spent
          </p>
        </div>

        {/* Active toggle */}
        <div className="flex items-center justify-between rounded-xl border border-gray-100 bg-gray-50/50 px-4 py-3">
          <div>
            <p className="text-sm font-medium text-gray-700">Active</p>
            <p className="text-xs text-gray-400">
              Inactive types are hidden from customers
            </p>
          </div>
          <button
            type="button"
            onClick={() => setValue('is_active', !isActive)}
            className={cn(
              'text-2xl transition',
              isActive ? 'text-emerald-500' : 'text-gray-300',
            )}
          >
            {isActive ? <RiToggleFill size={32} /> : <RiToggleLine size={32} />}
          </button>
        </div>
      </form>
    </Modal>
  );
}

// ── Helper ─────────────────────────────────────────

function formatKey(key) {
  return (key || '')
    .replace(/_/g, ' ')
    .replace(/\b\w/g, (c) => c.toUpperCase());
}

// ── Main Page ──────────────────────────────────────

export default function SettingsPage() {
  return (
    <div className="space-y-8">
      {/* Header */}
      <div>
        <h1 className="text-2xl font-bold text-gray-800">Settings</h1>
        <p className="mt-1 text-sm text-gray-400">
          Manage system configuration and campaign pricing
        </p>
      </div>

      <SystemSettingsSection />
      <CampaignTypesSection />
    </div>
  );
}
