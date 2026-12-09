<?php

namespace App\Application\Commands\Auth;

use App\Domain\Exceptions\InactiveUserException;
use App\Domain\Exceptions\UnauthenticatedException;
use App\Domain\Ports\TokenServiceInterface;
use App\Domain\Ports\UserRepositoryInterface;
use App\Infrastructure\Auth\CaslAbilityMapper;
use App\Infrastructure\Persistence\Eloquent\Models\User;
use Illuminate\Support\Facades\Hash;

class LoginUserHandler
{
    public function __construct(
        private readonly UserRepositoryInterface $users,
        private readonly TokenServiceInterface $tokenService,
        private readonly CaslAbilityMapper $abilityMapper,
    ) {}

    /**
     * @return array{
     *     access_token: string,
     *     token_type: string,
     *     expires_at: string|null,
     *     user: User,
     *     abilities: list<array{action: string, subject: string}>
     * }
     */
    public function handle(string $email, string $password): array
    {
        $user = $this->users->findByEmail($email);

        if ($user === null || ! Hash::check($password, $user->password)) {
            throw new UnauthenticatedException('Las credenciales proporcionadas son incorrectas.');
        }

        if (! $user->is_active) {
            throw new InactiveUserException('Tu usuario se encuentra desactivado.');
        }

        $token = $this->tokenService->createToken($user);

        return [
            ...$token,
            'user' => $user,
            'abilities' => $this->abilityMapper->mapForUser($user),
        ];
    }
}
