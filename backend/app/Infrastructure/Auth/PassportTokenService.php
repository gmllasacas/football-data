<?php

namespace App\Infrastructure\Auth;

use App\Domain\Ports\TokenServiceInterface;
use App\Infrastructure\Persistence\Eloquent\Models\User;
use Laravel\Passport\AccessToken;
use Laravel\Passport\Passport;
use Laravel\Passport\Token;

class PassportTokenService implements TokenServiceInterface
{
    /**
     * @return array{access_token: string, token_type: string, expires_at: string|null}
     */
    public function createToken(User $user, string $name = 'spa-token'): array
    {
        $tokenResult = $user->createToken($name);

        return [
            'access_token' => $tokenResult->accessToken,
            'token_type' => 'Bearer',
            'expires_at' => $tokenResult->token->expires_at?->toIso8601String(),
        ];
    }

    public function revokeCurrentToken(User $user): void
    {
        $token = $user->token();

        if ($token === null || $token->transient()) {
            return;
        }

        if ($token instanceof AccessToken || $token instanceof Token) {
            $token->revoke();
            $tokenId = $token instanceof AccessToken ? $token->oauth_access_token_id : $token->id;

            Passport::refreshToken()->newQuery()
                ->where('access_token_id', $tokenId)
                ->update(['revoked' => true]);
        }
    }

    public function revokeAllTokens(User $user): void
    {
        $tokenIds = $user->tokens()
            ->where('revoked', false)
            ->pluck('id')
            ->all();

        if ($tokenIds === []) {
            return;
        }

        $user->tokens()
            ->whereIn('id', $tokenIds)
            ->update(['revoked' => true]);

        Passport::refreshToken()->newQuery()
            ->whereIn('access_token_id', $tokenIds)
            ->update(['revoked' => true]);
    }
}
