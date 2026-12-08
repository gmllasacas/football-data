<?php

namespace App\Domain\Ports;

use App\Infrastructure\Persistence\Eloquent\Models\User;

interface TokenServiceInterface
{
    /**
     * @return array{access_token: string, token_type: string, expires_at: string|null}
     */
    public function createToken(User $user, string $name = 'spa-token'): array;

    public function revokeCurrentToken(User $user): void;

    public function revokeAllTokens(User $user): void;
}
