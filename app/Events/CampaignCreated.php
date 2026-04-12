<?php

namespace App\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class CampaignCreated
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public int $campaignId,
        public int $submitterUserId,
    ) {}
}
