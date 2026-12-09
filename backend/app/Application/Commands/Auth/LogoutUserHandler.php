<?php

namespace App\Application\Commands\Auth;

use App\Domain\Ports\TokenServiceInterface;
use App\Infrastructure\Persistence\Eloquent\Models\User;

class LogoutUserHandler
{
    public function __construct(
        private readonly TokenServiceInterface $tokenService,
    ) {}

    public function handle(User $user): void
    {
        $this->tokenService->revokeCurrentToken($user);
    }
}
