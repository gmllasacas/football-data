<?php

namespace App\Application\Commands\Users;

use App\Domain\Exceptions\ResourceNotFoundException;
use App\Domain\Ports\UserRepositoryInterface;
use App\Infrastructure\Persistence\Eloquent\Models\User;

class UpdateUserHandler
{
    public function __construct(
        private readonly UserRepositoryInterface $users,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function handle(int $userId, array $data): User
    {
        $user = $this->users->findById($userId);

        if ($user === null) {
            throw new ResourceNotFoundException('El usuario solicitado no existe.');
        }

        $payload = array_filter([
            'name' => $data['name'] ?? null,
            'email' => $data['email'] ?? null,
            'password' => ! empty($data['password']) ? $data['password'] : null,
            'role_id' => isset($data['role_id']) ? (int) $data['role_id'] : null,
        ], static fn (mixed $value): bool => $value !== null);

        return $this->users->update($user, $payload);
    }
}
