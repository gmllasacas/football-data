<?php

namespace App\Application\Listeners;

use App\Domain\Events\UserDeactivated;
use App\Domain\Ports\TokenServiceInterface;
use App\Domain\Ports\UserRepositoryInterface;

class RevokeUserTokensOnDeactivation
{
    public function __construct(
        private readonly UserRepositoryInterface $users,
        private readonly TokenServiceInterface $tokenService,
    ) {}

    public function handle(UserDeactivated $event): void
    {
        $user = $this->users->findById($event->userId);

        if ($user !== null) {
            $this->tokenService->revokeAllTokens($user);
        }
    }
}
