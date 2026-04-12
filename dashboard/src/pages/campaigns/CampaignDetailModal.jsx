import { useState, useEffect } from 'react';
import { useQuery, useMutation, useQueryClient } from '@tanstack/react-query';
import { useForm } from 'react-hook-form';
import toast from 'react-hot-toast';
import { motion, AnimatePresence } from 'framer-motion';
import {
  RiLinkM,
  RiExternalLinkLine,
  RiCheckLine,
  RiCloseLine,
  RiPauseLine,
  RiPlayLine,
  RiRefreshLine,
  RiUserLine,
  RiMailLine,
  RiCalendarLine,
  RiMoneyDollarCircleLine,
} from 'react-icons/ri';

import { campaigns } from '../../api/endpoints';
import Modal from '../../components/ui/Modal';
import Button from '../../components/ui/Button';
import Input from '../../components/ui/Input';
import StatusBadge from '../../components/ui/StatusBadge';
import Badge from '../../components/ui/Badge';
import { PageSpinner } from '../../components/ui/LoadingSpinner';
import { formatMoney, formatDate, formatDateTime, cn } from '../../utils/helpers';

export default function CampaignDetailModal({
  open,
  onClose,
  campaignId,
  onMutationSuccess,
}) {
  const queryClient = useQueryClient();
  const [showRejectForm, setShowRejectForm] = useState(false);
  const [showLinkForm, setShowLinkForm] = useState(false);

  // Fetch full campaign detail
  const { data: campaign, isLoading } = useQuery({
    queryKey: ['campaign', campaignId],
    queryFn: () => campaigns.getCampaign(campaignId),
    enabled: !!campaignId && open,
  });

  // Forms
  const linkForm = useForm({ defaultValues: { meta_link: '' } });
  const rejectForm = useForm({ defaultValues: { reason: '' } });
  const approveForm = useForm({ defaultValues: { meta_link: '' } });

  // Reset state when campaign changes
  useEffect(() => {
    setShowRejectForm(false);
    setShowLinkForm(false);
    linkForm.reset({ meta_link: '' });
    rejectForm.reset({ reason: '' });
    approveForm.reset({ meta_link: '' });
  }, [campaignId]);

  // ── Mutations ──

  const handleSuccess = (msg) => {
    toast.success(msg);
    queryClient.invalidateQueries({ queryKey: ['campaigns'] });
    queryClient.invalidateQueries({ queryKey: ['campaign', campaignId] });
    onMutationSuccess?.();
  };

  const approveMutation = useMutation({
    mutationFn: (data) => campaigns.approveCampaign(campaignId, data),
    onSuccess: () => {
      handleSuccess('Campaign approved successfully');
      onClose();
    },
    onError: (err) => toast.error(err.message || 'Failed to approve campaign'),
  });

  const rejectMutation = useMutation({
    mutationFn: (data) => campaigns.rejectCampaign(campaignId, data),
    onSuccess: () => {
      handleSuccess('Campaign rejected');
      onClose();
    },
    onError: (err) => toast.error(err.message || 'Failed to reject campaign'),
  });

  const pauseMutation = useMutation({
    mutationFn: () => campaigns.pauseCampaign(campaignId),
    onSuccess: () => handleSuccess('Campaign paused'),
    onError: (err) => toast.error(err.message || 'Failed to pause campaign'),
  });

  const resumeMutation = useMutation({
    mutationFn: () => campaigns.resumeCampaign(campaignId),
    onSuccess: () => handleSuccess('Campaign resumed'),
    onError: (err) => toast.error(err.message || 'Failed to resume campaign'),
  });

  const linkMutation = useMutation({
    mutationFn: (data) => campaigns.setMetaLink(campaignId, data),
    onSuccess: () => {
      handleSuccess('Meta link updated');
      setShowLinkForm(false);
    },
    onError: (err) => toast.error(err.message || 'Failed to set link'),
  });

  const syncMutation = useMutation({
    mutationFn: () => campaigns.syncCampaign(campaignId),
    onSuccess: () => handleSuccess('Campaign synced'),
    onError: (err) => toast.error(err.message || 'Failed to sync campaign'),
  });

  // ── Handlers ──

  function handleApprove(data) {
    // If pending and no meta_link set yet, prompt
    if (!campaign?.meta_link && !data.meta_link) {
      toast.error('Please set a Meta link before approving');
      return;
    }
    approveMutation.mutate(data);
  }

  function handleReject(data) {
    if (!data.reason?.trim()) {
      toast.error('Please provide a rejection reason');
      return;
    }
    rejectMutation.mutate(data);
  }

  function handleSetLink(data) {
    if (!data.meta_link?.trim()) {
      toast.error('Please enter a valid link');
      return;
    }
    linkMutation.mutate(data);
  }

  // ── Info row helper ──
  function InfoRow({ icon: Icon, label, children }) {
    return (
      <div className="flex items-start gap-3 py-2">
        {Icon && (
          <div className="mt-0.5 flex h-8 w-8 flex-shrink-0 items-center justify-center rounded-lg bg-gray-50 text-gray-400">
            <Icon size={16} />
          </div>
        )}
        <div className="min-w-0 flex-1">
          <p className="text-xs font-medium text-gray-400">{label}</p>
          <p className="mt-0.5 text-sm text-gray-700">{children || '—'}</p>
        </div>
      </div>
    );
  }

  const c = campaign;
  const hasLink = !!c?.meta_link;
  const isPending = c?.status === 'pending_approval';
  const isActive = c?.status === 'active';
  const isPaused = c?.status === 'paused';

  return (
    <Modal open={open} onClose={onClose} title="Campaign Details" size="xl">
      {isLoading || !c ? (
        <PageSpinner />
      ) : (
        <div className="space-y-6">
          {/* Header */}
          <div className="flex items-center justify-between">
            <div>
              <h2 className="text-xl font-bold text-gray-800">
                {c.name || c.campaign_name}
              </h2>
              <p className="mt-1 text-sm text-gray-400">ID: {c.id}</p>
            </div>
            <StatusBadge status={c.status} className="text-sm px-3 py-1" />
          </div>

          {/* Info Grid */}
          <div className="grid grid-cols-1 gap-x-8 gap-y-1 sm:grid-cols-2 lg:grid-cols-3">
            <InfoRow icon={RiUserLine} label="Customer">
              <span className="font-medium">{c.customer?.name || c.user?.name || '—'}</span>
              {(c.customer?.email || c.user?.email) && (
                <span className="ml-2 text-xs text-gray-400">
                  ({c.customer?.email || c.user?.email})
                </span>
              )}
            </InfoRow>

            <InfoRow label="Type">
              <Badge variant="info">{c.type || c.campaign_type?.name || '—'}</Badge>
            </InfoRow>

            <InfoRow icon={RiMoneyDollarCircleLine} label="Budget">
              {formatMoney(c.budget)}
            </InfoRow>

            <InfoRow label="Daily Budget">
              {c.daily_budget ? formatMoney(c.daily_budget) : '—'}
            </InfoRow>

            <InfoRow label="Spent">
              {formatMoney(c.spent || c.amount_spent || 0)}
            </InfoRow>

            <InfoRow icon={RiCalendarLine} label="Start Date">
              {formatDate(c.start_date)}
            </InfoRow>

            <InfoRow icon={RiCalendarLine} label="End Date">
              {formatDate(c.end_date)}
            </InfoRow>

            <InfoRow label="Created">
              {formatDateTime(c.created_at)}
            </InfoRow>
          </div>

          {/* Targeting */}
          {(c.age_from || c.age_to || c.gender || c.targeting) && (
            <div className="rounded-xl border border-gray-100 bg-gray-50/50 p-4">
              <h4 className="mb-3 text-sm font-semibold text-gray-600">
                Targeting
              </h4>
              <div className="flex flex-wrap gap-3">
                {(c.age_from || c.age_to || c.targeting?.age_from) && (
                  <Badge variant="info">
                    Age: {c.age_from || c.targeting?.age_from || '?'} -{' '}
                    {c.age_to || c.targeting?.age_to || '?'}
                  </Badge>
                )}
                {(c.gender || c.targeting?.gender) && (
                  <Badge variant="default">
                    Gender: {c.gender || c.targeting?.gender}
                  </Badge>
                )}
                {c.targeting?.locations && (
                  <Badge variant="default">
                    Locations: {Array.isArray(c.targeting.locations) ? c.targeting.locations.join(', ') : c.targeting.locations}
                  </Badge>
                )}
              </div>
            </div>
          )}

          {/* Meta Link Section */}
          <div className="rounded-xl border border-gray-100 bg-gray-50/50 p-4">
            <h4 className="mb-3 text-sm font-semibold text-gray-600">
              Meta Link
            </h4>

            {hasLink && !showLinkForm ? (
              <div className="flex items-center gap-3">
                <a
                  href={c.meta_link}
                  target="_blank"
                  rel="noopener noreferrer"
                  className="flex items-center gap-1.5 text-sm font-medium text-blue-600 hover:text-blue-700 hover:underline"
                >
                  <RiExternalLinkLine size={14} />
                  {c.meta_link}
                </a>
                <Button
                  variant="ghost"
                  size="sm"
                  icon={RiLinkM}
                  onClick={() => {
                    linkForm.setValue('meta_link', c.meta_link);
                    setShowLinkForm(true);
                  }}
                >
                  Update Link
                </Button>
              </div>
            ) : (
              <form
                onSubmit={linkForm.handleSubmit(handleSetLink)}
                className="flex items-end gap-3"
              >
                <div className="flex-1">
                  <Input
                    placeholder="https://..."
                    {...linkForm.register('meta_link', { required: true })}
                    error={linkForm.formState.errors.meta_link && 'Link is required'}
                  />
                </div>
                <Button
                  type="submit"
                  size="sm"
                  icon={RiLinkM}
                  loading={linkMutation.isPending}
                >
                  {hasLink ? 'Update' : 'Set'} Link
                </Button>
                {showLinkForm && (
                  <Button
                    type="button"
                    variant="ghost"
                    size="sm"
                    onClick={() => setShowLinkForm(false)}
                  >
                    Cancel
                  </Button>
                )}
              </form>
            )}
          </div>

          {/* Action Buttons */}
          <div className="flex flex-wrap items-center gap-3 border-t border-gray-100 pt-4">
            {/* Sync */}
            <Button
              variant="outline"
              size="sm"
              icon={RiRefreshLine}
              onClick={() => syncMutation.mutate()}
              loading={syncMutation.isPending}
            >
              Sync
            </Button>

            <div className="flex-1" />

            {/* Pending: Approve / Reject */}
            {isPending && !showRejectForm && (
              <>
                <Button
                  variant="ghost"
                  size="sm"
                  icon={RiCloseLine}
                  className="text-red-600 hover:bg-red-50"
                  onClick={() => setShowRejectForm(true)}
                >
                  Reject
                </Button>
                <Button
                  size="sm"
                  icon={RiCheckLine}
                  className="bg-emerald-500 hover:bg-emerald-600"
                  onClick={() => handleApprove(approveForm.getValues())}
                  loading={approveMutation.isPending}
                >
                  Approve
                </Button>
              </>
            )}

            {/* Reject form */}
            <AnimatePresence>
              {isPending && showRejectForm && (
                <motion.div
                  initial={{ opacity: 0, height: 0 }}
                  animate={{ opacity: 1, height: 'auto' }}
                  exit={{ opacity: 0, height: 0 }}
                  className="w-full"
                >
                  <form
                    onSubmit={rejectForm.handleSubmit(handleReject)}
                    className="space-y-3"
                  >
                    <textarea
                      {...rejectForm.register('reason', { required: true })}
                      placeholder="Reason for rejection..."
                      rows={3}
                      className="w-full rounded-xl border border-gray-200 px-4 py-2.5 text-sm text-gray-700 placeholder-gray-400 transition focus:border-red-300 focus:outline-none focus:ring-2 focus:ring-red-100"
                    />
                    {rejectForm.formState.errors.reason && (
                      <p className="text-xs text-red-500">
                        Please provide a rejection reason
                      </p>
                    )}
                    <div className="flex justify-end gap-2">
                      <Button
                        type="button"
                        variant="ghost"
                        size="sm"
                        onClick={() => setShowRejectForm(false)}
                      >
                        Cancel
                      </Button>
                      <Button
                        type="submit"
                        variant="danger"
                        size="sm"
                        icon={RiCloseLine}
                        loading={rejectMutation.isPending}
                      >
                        Confirm Reject
                      </Button>
                    </div>
                  </form>
                </motion.div>
              )}
            </AnimatePresence>

            {/* Active: Pause */}
            {isActive && (
              <Button
                variant="outline"
                size="sm"
                icon={RiPauseLine}
                className="border-orange-200 text-orange-600 hover:bg-orange-50"
                onClick={() => pauseMutation.mutate()}
                loading={pauseMutation.isPending}
              >
                Pause Campaign
              </Button>
            )}

            {/* Paused: Resume */}
            {isPaused && (
              <Button
                size="sm"
                icon={RiPlayLine}
                onClick={() => resumeMutation.mutate()}
                loading={resumeMutation.isPending}
              >
                Resume Campaign
              </Button>
            )}
          </div>
        </div>
      )}
    </Modal>
  );
}
