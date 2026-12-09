<?php

namespace App\Http\Middleware;

use App\Domain\Exceptions\UnauthorizedDomainActionException;
use App\Infrastructure\Persistence\Eloquent\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckAbility
{
    public function handle(Request $request, Closure $next, string $action, string $subject): Response
    {
        $user = $request->user();

        if (! $user instanceof User) {
            throw new UnauthorizedDomainActionException('No tienes permiso para realizar esta acción.');
        }

        $user->loadMissing('role.permissions');
        $role = $user->role;

        if ($role === null) {
            throw new UnauthorizedDomainActionException('No tienes permiso para realizar esta acción.');
        }

        if ($role->slug === 'admin') {
            return $next($request);
        }

        $hasPermission = $role->permissions->contains(
            static fn ($permission): bool => ($permission->action === $action && $permission->subject === $subject)
                || ($permission->action === 'manage' && $permission->subject === 'all')
        );

        if (! $hasPermission) {
            throw new UnauthorizedDomainActionException('No tienes permiso para realizar esta acción.');
        }

        return $next($request);
    }
}
