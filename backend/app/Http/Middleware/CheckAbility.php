<?php

namespace App\Http\Middleware;

use App\Application\Support\PermissionChecker;
use App\Domain\Exceptions\UnauthorizedDomainActionException;
use App\Infrastructure\Persistence\Eloquent\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckAbility
{
    public function __construct(
        private readonly PermissionChecker $permissions,
    ) {}

    public function handle(Request $request, Closure $next, string $action, string $subject): Response
    {
        $user = $request->user();

        if (! $user instanceof User || ! $this->permissions->allows($user, $action, $subject)) {
            throw new UnauthorizedDomainActionException('No tienes permiso para realizar esta acción.');
        }

        return $next($request);
    }
}
