<?php

namespace App\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class TopUpRequested
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public int $topUpRequestId,
    ) {}
}
