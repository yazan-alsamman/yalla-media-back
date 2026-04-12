<?php

namespace App\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class CampaignLinked
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public int $campaignId,
        public int $actorUserId,
    ) {}
}
