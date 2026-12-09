<?php

namespace App\Providers;

use App\Application\Listeners\RevokeUserTokensOnDeactivation;
use App\Domain\Events\UserDeactivated;
use App\Domain\Ports\RoleRepositoryInterface;
use App\Domain\Ports\TokenServiceInterface;
use App\Domain\Ports\UserRepositoryInterface;
use App\Infrastructure\Auth\CaslAbilityMapper;
use App\Infrastructure\Auth\PassportTokenService;
use App\Infrastructure\Persistence\Eloquent\Repositories\EloquentRoleRepository;
use App\Infrastructure\Persistence\Eloquent\Repositories\EloquentUserRepository;
use Carbon\CarbonInterval;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;
use Laravel\Passport\Passport;

class HexagonalServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(CaslAbilityMapper::class);
        $this->app->bind(UserRepositoryInterface::class, EloquentUserRepository::class);
        $this->app->bind(RoleRepositoryInterface::class, EloquentRoleRepository::class);
        $this->app->bind(TokenServiceInterface::class, PassportTokenService::class);
    }

    public function boot(): void
    {
        Passport::tokensExpireIn(CarbonInterval::days(1));
        Passport::refreshTokensExpireIn(CarbonInterval::days(7));

        Event::listen(UserDeactivated::class, RevokeUserTokensOnDeactivation::class);
    }
}
