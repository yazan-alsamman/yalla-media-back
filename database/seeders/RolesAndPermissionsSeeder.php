<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class RolesAndPermissionsSeeder extends Seeder
{
    public function run(): void
    {
        // Reset cached roles and permissions
        app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();

        // ─── Define Permissions ────────────────────────────────

        $permissions = [
            // User management
            'users.view',
            'users.create',
            'users.edit',
            'users.delete',
            'users.create_admin',
            'users.create_super_admin',

            // Campaign management
            'campaigns.view',
            'campaigns.view_own',
            'campaigns.create',
            'campaigns.edit',
            'campaigns.delete',
            'campaigns.approve',
            'campaigns.reject',

            // Financial
            'wallets.view_all',
            'wallets.view_own',
            'wallets.add_balance',
            'transactions.view_all',
            'transactions.view_own',
            'profits.view',

            // Receipts
            'receipts.view',
            'receipts.create',
            'receipts.approve',

            // Reports
            'reports.financial',
            'reports.dormant_accounts',
            'reports.zero_balance',
            'reports.employee_activity',

            // Ad accounts
            'ad_accounts.view_all',
            'ad_accounts.view_own',
            'ad_accounts.create',
            'ad_accounts.delete',

            // Settings
            'settings.manage',

            // Notifications
            'notifications.send',

            // Tasks
            'tasks.view',
            'tasks.view_own',
            'tasks.create',
            'tasks.edit',
            'tasks.reassign',
            'tasks.cancel',
        ];

        foreach ($permissions as $permission) {
            Permission::firstOrCreate(['name' => $permission]);
        }

        // ─── Define Roles ──────────────────────────────────────

        // Super Admin — full access
        $superAdmin = Role::firstOrCreate(['name' => 'super_admin']);
        $superAdmin->givePermissionTo(Permission::all());

        // Admin — إدارة العملاء وسير الاشتراك فقط (بدون حملات/إعدادات/تقارير تنفيذية)
        $admin = Role::firstOrCreate(['name' => 'admin']);
        $admin->syncPermissions([
            'users.view',
            'users.create',
            'users.edit',
            'users.delete',
            'wallets.view_all',
            'wallets.add_balance',
            'reports.dormant_accounts',
            'reports.zero_balance',
            'tasks.view',
            'tasks.reassign',
            'tasks.cancel',
        ]);

        // Employee — campaign management + own tasks
        $employee = Role::firstOrCreate(['name' => 'employee']);
        $employee->givePermissionTo([
            'campaigns.view',
            'campaigns.edit',
            'campaigns.approve',
            'campaigns.reject',
            'ad_accounts.view_all',
            'tasks.view_own',
        ]);

        // Accountant — financial + receipts + own tasks
        $accountant = Role::firstOrCreate(['name' => 'accountant']);
        $accountant->givePermissionTo([
            'wallets.view_all',
            'wallets.add_balance',
            'transactions.view_all',
            'profits.view',
            'receipts.view',
            'receipts.create',
            'tasks.view_own',
        ]);

        // Customer — self-service
        $customer = Role::firstOrCreate(['name' => 'customer']);
        $customer->givePermissionTo([
            'campaigns.view_own',
            'campaigns.create',
            'wallets.view_own',
            'transactions.view_own',
            'ad_accounts.view_own',
            'ad_accounts.create',
            'ad_accounts.delete',
        ]);
    }
}
