<?php

namespace App\Application\Queries\Auth;

use App\Infrastructure\Auth\CaslAbilityMapper;
use App\Infrastructure\Persistence\Eloquent\Models\User;

class GetCurrentUserHandler
{
    public function __construct(
        private readonly CaslAbilityMapper $abilityMapper,
    ) {}

    /**
     * @return array{user: User, abilities: list<array{action: string, subject: string}>}
     */
    public function handle(User $user): array
    {
        $user->loadMissing('role.permissions');

        return [
            'user' => $user,
            'abilities' => $this->abilityMapper->mapForUser($user),
        ];
    }
}
