<?php

namespace Database\Seeders;

use App\Models\CampaignType;
use Illuminate\Database\Seeder;

class CampaignTypesSeeder extends Seeder
{
    public function run(): void
    {
        $types = [
            [
                'name' => 'messages',
                'slug' => 'messages',
                'display_name' => 'Messages Campaign',
                'description' => 'Drive conversations through Messenger, WhatsApp, or Instagram Direct.',
                'metric_name' => 'messages',
                'rate_per_dollar' => 3.00, // 1$ = 3 messages
                'sort_order' => 1,
            ],
            [
                'name' => 'visits',
                'slug' => 'visits',
                'display_name' => 'Visits Campaign',
                'description' => 'Drive traffic to your website or landing page.',
                'metric_name' => 'taps',
                'rate_per_dollar' => 20.00, // 1$ = 20 taps
                'sort_order' => 2,
            ],
            [
                'name' => 'interaction',
                'slug' => 'interaction',
                'display_name' => 'Interaction Campaign',
                'description' => 'Increase engagement with your posts and page.',
                'metric_name' => 'interactions',
                'rate_per_dollar' => 50.00, // 1$ = 50 interactions
                'sort_order' => 3,
            ],
            [
                'name' => 'views',
                'slug' => 'views',
                'display_name' => 'Views Campaign',
                'description' => 'Maximize video views and brand awareness.',
                'metric_name' => 'views',
                'rate_per_dollar' => 0.00, // no fixed rate — varies
                'sort_order' => 4,
            ],
        ];

        foreach ($types as $type) {
            CampaignType::updateOrCreate(
                ['slug' => $type['slug']],
                $type
            );
        }
    }
}
