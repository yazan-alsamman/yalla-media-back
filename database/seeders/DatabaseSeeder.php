<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application database.
     *
     * Full reset + demo data (staff, 20 scenario customers, extra demo customers, subscriptions, reports):
     *   php artisan migrate:fresh --seed
     */
    public function run(): void
    {
        $this->call([
            RolesAndPermissionsSeeder::class,
            ClientOnboardingWorkflowSeeder::class,
            CampaignTypesSeeder::class,
            SystemSettingsSeeder::class,
            YallaScenarioSeeder::class,
            DemoDataSeeder::class,
            ComprehensiveDemoSeeder::class,
        ]);
    }
}
