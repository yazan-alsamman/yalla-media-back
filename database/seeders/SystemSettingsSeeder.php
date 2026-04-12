<?php

namespace Database\Seeders;

use App\Models\SystemSetting;
use Illuminate\Database\Seeder;

class SystemSettingsSeeder extends Seeder
{
    public function run(): void
    {
        $settings = [
            [
                'key' => 'low_balance_threshold',
                'value' => '10',
                'type' => 'float',
                'group' => 'wallet',
                'description' => 'Dollar amount below which a low-balance warning is triggered.',
            ],
            [
                'key' => 'minimum_balance',
                'value' => '10',
                'type' => 'float',
                'group' => 'wallet',
                'description' => 'Minimum balance a customer must maintain.',
            ],
            [
                'key' => 'meta_sync_interval_minutes',
                'value' => '15',
                'type' => 'integer',
                'group' => 'meta',
                'description' => 'How often to sync campaign insights from Meta (in minutes).',
            ],
            [
                'key' => 'default_currency',
                'value' => 'USD',
                'type' => 'string',
                'group' => 'general',
                'description' => 'Default currency for the system.',
            ],
        ];

        foreach ($settings as $setting) {
            SystemSetting::updateOrCreate(
                ['key' => $setting['key']],
                $setting
            );
        }
    }
}
