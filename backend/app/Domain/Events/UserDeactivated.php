<?php

namespace App\Domain\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class UserDeactivated
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public readonly int $userId,
    ) {}
}
