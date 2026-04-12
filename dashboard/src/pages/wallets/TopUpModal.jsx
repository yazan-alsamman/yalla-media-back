import { useEffect } from 'react';
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query';
import { useForm } from 'react-hook-form';
import toast from 'react-hot-toast';
import { RiAddLine, RiSearchLine, RiWalletLine } from 'react-icons/ri';

import { wallets } from '../../api/endpoints';
import Modal from '../../components/ui/Modal';
import Button from '../../components/ui/Button';
import Input from '../../components/ui/Input';
import Select from '../../components/ui/Select';
import { formatMoney, cn } from '../../utils/helpers';

export default function TopUpModal({ open, onClose, user, onSuccess }) {
  const queryClient = useQueryClient();

  const {
    register,
    handleSubmit,
    reset,
    watch,
    setValue,
    formState: { errors },
  } = useForm({
    defaultValues: {
      user_id: '',
      amount: '',
      description: '',
    },
  });

  const selectedUserId = watch('user_id');

  // Fetch wallets for user selection when no user is pre-filled
  const walletsQuery = useQuery({
    queryKey: ['wallets', 'all-for-select'],
    queryFn: () => wallets.getWallets({ per_page: 999 }),
    enabled: open && !user,
  });

  const walletOptions = (walletsQuery.data?.data || walletsQuery.data || []).map(
    (w) => ({
      value: String(w.user_id || w.user?.id || w.id),
      label: `${w.user?.name || w.name || 'Unknown'} (${w.user?.email || w.email || ''})`,
      balance: w.balance,
      name: w.user?.name || w.name,
    }),
  );

  // Find selected wallet's balance
  const selectedWallet = user
    ? user
    : walletOptions.find((w) => w.value === String(selectedUserId));

  const displayBalance = user
    ? user.balance
    : selectedWallet?.balance;

  // Reset form when modal opens/closes or user changes
  useEffect(() => {
    if (open) {
      reset({
        user_id: user?.user_id ? String(user.user_id) : '',
        amount: '',
        description: '',
      });
    }
  }, [open, user, reset]);

  // Mutation
  const topUpMutation = useMutation({
    mutationFn: (data) =>
      wallets.topUpWallet({
        user_id: Number(data.user_id),
        amount: Number(data.amount),
        description: data.description || undefined,
      }),
    onSuccess: () => {
      toast.success('Balance added successfully');
      queryClient.invalidateQueries({ queryKey: ['wallets'] });
      queryClient.invalidateQueries({ queryKey: ['transactions'] });
      queryClient.invalidateQueries({ queryKey: ['profits'] });
      onSuccess?.();
      onClose();
    },
    onError: (err) => {
      toast.error(err.message || 'Failed to add balance');
    },
  });

  function onSubmit(data) {
    topUpMutation.mutate(data);
  }

  return (
    <Modal
      open={open}
      onClose={onClose}
      title="Top Up Wallet"
      footer={
        <>
          <Button variant="ghost" onClick={onClose}>
            Cancel
          </Button>
          <Button
            icon={RiAddLine}
            onClick={handleSubmit(onSubmit)}
            loading={topUpMutation.isPending}
            className="bg-gradient-to-r from-amber-500 to-amber-600 text-white hover:brightness-110"
          >
            Add Balance
          </Button>
        </>
      }
    >
      <form onSubmit={handleSubmit(onSubmit)} className="space-y-5">
        {/* Customer selection */}
        {user ? (
          <div className="rounded-xl border border-gray-100 bg-gray-50/80 p-4">
            <div className="flex items-center gap-3">
              <div className="flex h-10 w-10 items-center justify-center rounded-full bg-amber-100 text-amber-600">
                <RiWalletLine size={20} />
              </div>
              <div className="flex-1">
                <p className="font-medium text-gray-800">{user.name}</p>
                <p className="text-xs text-gray-400">{user.email}</p>
              </div>
              <div className="text-right">
                <p className="text-xs text-gray-400">Current Balance</p>
                <p className="text-lg font-bold text-gray-800">
                  {formatMoney(user.balance)}
                </p>
              </div>
            </div>
            <input type="hidden" {...register('user_id')} />
          </div>
        ) : (
          <div>
            <Select
              label="Customer"
              options={walletOptions}
              placeholder="Select a customer..."
              error={errors.user_id?.message}
              {...register('user_id', {
                required: 'Please select a customer',
              })}
            />

            {/* Show balance of selected customer */}
            {selectedUserId && displayBalance != null && (
              <div className="mt-2 flex items-center gap-2 rounded-lg bg-gray-50 px-3 py-2">
                <RiWalletLine size={14} className="text-gray-400" />
                <span className="text-xs text-gray-500">Current balance:</span>
                <span className="text-sm font-semibold text-gray-700">
                  {formatMoney(displayBalance)}
                </span>
              </div>
            )}
          </div>
        )}

        {/* Amount */}
        <Input
          label="Amount"
          type="number"
          step="0.01"
          min="0.01"
          placeholder="Enter amount..."
          error={errors.amount?.message}
          {...register('amount', {
            required: 'Amount is required',
            min: { value: 0.01, message: 'Amount must be greater than 0' },
            validate: (v) =>
              !isNaN(Number(v)) || 'Please enter a valid number',
          })}
        />

        {/* Description */}
        <Input
          label="Description (optional)"
          placeholder="e.g. Manual top-up, Bonus credit..."
          {...register('description')}
        />
      </form>
    </Modal>
  );
}
