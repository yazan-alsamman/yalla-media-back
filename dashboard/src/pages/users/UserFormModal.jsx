import { useEffect } from 'react';
import { useForm } from 'react-hook-form';
import { useMutation, useQueryClient } from '@tanstack/react-query';
import toast from 'react-hot-toast';
import Modal from '../../components/ui/Modal';
import Input from '../../components/ui/Input';
import Select from '../../components/ui/Select';
import Button from '../../components/ui/Button';
import { users } from '../../api/endpoints';
import useAuthStore from '../../store/authStore';

const STATUS_OPTIONS = [
  { value: 'active', label: 'Active' },
  { value: 'inactive', label: 'Inactive' },
  { value: 'suspended', label: 'Suspended' },
];

export default function UserFormModal({ open, onClose, user: editUser }) {
  const queryClient = useQueryClient();
  const { hasRole } = useAuthStore();
  const isEdit = !!editUser;

  const ROLE_OPTIONS = [
    ...(hasRole('super_admin') ? [{ value: 'super_admin', label: 'Super Admin' }] : []),
    { value: 'admin', label: 'Admin' },
    { value: 'employee', label: 'Employee' },
    { value: 'accountant', label: 'Accountant' },
    { value: 'customer', label: 'Customer' },
  ];

  const {
    register,
    handleSubmit,
    reset,
    formState: { errors },
  } = useForm({
    defaultValues: {
      name: '',
      email: '',
      password: '',
      phone: '',
      role: 'customer',
      status: 'active',
    },
  });

  // Reset form when modal opens with edit data
  useEffect(() => {
    if (open) {
      if (editUser) {
        reset({
          name: editUser.name || '',
          email: editUser.email || '',
          password: '',
          phone: editUser.phone || '',
          role: editUser.role || 'customer',
          status: editUser.status || 'active',
        });
      } else {
        reset({
          name: '',
          email: '',
          password: '',
          phone: '',
          role: 'customer',
          status: 'active',
        });
      }
    }
  }, [open, editUser, reset]);

  const createMutation = useMutation({
    mutationFn: (data) => users.createUser(data),
    onSuccess: () => {
      toast.success('User created successfully');
      queryClient.invalidateQueries({ queryKey: ['users'] });
      onClose();
    },
    onError: (err) => {
      toast.error(err?.response?.data?.message || 'Failed to create user');
    },
  });

  const updateMutation = useMutation({
    mutationFn: (data) => users.updateUser(editUser.id, data),
    onSuccess: () => {
      toast.success('User updated successfully');
      queryClient.invalidateQueries({ queryKey: ['users'] });
      onClose();
    },
    onError: (err) => {
      toast.error(err?.response?.data?.message || 'Failed to update user');
    },
  });

  const isSubmitting = createMutation.isPending || updateMutation.isPending;

  const onSubmit = (data) => {
    // Remove empty password on edit
    const payload = { ...data };
    if (isEdit && !payload.password) {
      delete payload.password;
    }
    if (isEdit) {
      updateMutation.mutate(payload);
    } else {
      createMutation.mutate(payload);
    }
  };

  return (
    <Modal
      open={open}
      onClose={onClose}
      title={isEdit ? 'Edit User' : 'Add New User'}
      size="md"
      footer={
        <>
          <Button variant="outline" onClick={onClose} disabled={isSubmitting}>
            Cancel
          </Button>
          <Button
            loading={isSubmitting}
            onClick={handleSubmit(onSubmit)}
          >
            {isEdit ? 'Save Changes' : 'Create User'}
          </Button>
        </>
      }
    >
      <form onSubmit={handleSubmit(onSubmit)} className="space-y-4">
        <Input
          label="Full Name"
          placeholder="John Doe"
          error={errors.name?.message}
          {...register('name', { required: 'Name is required' })}
        />

        <Input
          label="Email Address"
          type="email"
          placeholder="john@example.com"
          error={errors.email?.message}
          {...register('email', {
            required: 'Email is required',
            pattern: {
              value: /^[^\s@]+@[^\s@]+\.[^\s@]+$/,
              message: 'Enter a valid email',
            },
          })}
        />

        {!isEdit && (
          <Input
            label="Password"
            type="password"
            placeholder="Min. 6 characters"
            error={errors.password?.message}
            {...register('password', {
              required: isEdit ? false : 'Password is required',
              minLength: { value: 6, message: 'Min 6 characters' },
            })}
          />
        )}

        <Input
          label="Phone Number"
          type="tel"
          placeholder="+1 234 567 890"
          error={errors.phone?.message}
          {...register('phone')}
        />

        <div className="grid grid-cols-2 gap-4">
          <Select
            label="Role"
            options={ROLE_OPTIONS}
            error={errors.role?.message}
            {...register('role', { required: 'Role is required' })}
          />

          <Select
            label="Status"
            options={STATUS_OPTIONS}
            error={errors.status?.message}
            {...register('status', { required: 'Status is required' })}
          />
        </div>
      </form>
    </Modal>
  );
}
