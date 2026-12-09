<?php

namespace App\Http\Middleware;

use App\Domain\Exceptions\InactiveUserException;
use App\Infrastructure\Persistence\Eloquent\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserIsActive
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user instanceof User || ! $user->is_active) {
            throw new InactiveUserException('Tu usuario se encuentra desactivado.');
        }

        return $next($request);
    }
}
