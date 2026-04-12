<?php

namespace App\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class CampaignActivated
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public int $campaignId,
        public int $actorUserId,
        /** @var 'approve'|'complete_linking' */
        public string $source,
    ) {}
}
