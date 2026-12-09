<?php

namespace App\Providers;

use App\Application\Listeners\LogFootballDomainEvents;
use App\Application\Listeners\RevokeUserTokensOnDeactivation;
use App\Domain\Events\CompetitionImported;
use App\Domain\Events\CompetitionImportFailed;
use App\Domain\Events\CompetitionImportQueued;
use App\Domain\Events\UserDeactivated;
use App\Domain\Ports\CompetitionRepositoryInterface;
use App\Domain\Ports\FootballDataGatewayInterface;
use App\Domain\Ports\ImportJobRepositoryInterface;
use App\Domain\Ports\PlayerRepositoryInterface;
use App\Domain\Ports\RateLimiterInterface;
use App\Domain\Ports\RoleRepositoryInterface;
use App\Domain\Ports\TeamRepositoryInterface;
use App\Domain\Ports\TokenServiceInterface;
use App\Domain\Ports\UserRepositoryInterface;
use App\Infrastructure\Auth\CaslAbilityMapper;
use App\Infrastructure\Auth\PassportTokenService;
use App\Infrastructure\External\FootballData\HttpFootballDataGateway;
use App\Infrastructure\External\FootballData\MockFootballDataGateway;
use App\Infrastructure\External\FootballData\RedisFootballDataRateLimiter;
use App\Infrastructure\Persistence\Eloquent\Repositories\EloquentCompetitionRepository;
use App\Infrastructure\Persistence\Eloquent\Repositories\EloquentImportJobRepository;
use App\Infrastructure\Persistence\Eloquent\Repositories\EloquentPlayerRepository;
use App\Infrastructure\Persistence\Eloquent\Repositories\EloquentRoleRepository;
use App\Infrastructure\Persistence\Eloquent\Repositories\EloquentTeamRepository;
use App\Infrastructure\Persistence\Eloquent\Repositories\EloquentUserRepository;
use Carbon\CarbonInterval;
use Illuminate\Contracts\Cache\Repository as CacheRepository;
use Illuminate\Support\Facades\Cache;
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
        $this->app->bind(CompetitionRepositoryInterface::class, EloquentCompetitionRepository::class);
        $this->app->bind(TeamRepositoryInterface::class, EloquentTeamRepository::class);
        $this->app->bind(PlayerRepositoryInterface::class, EloquentPlayerRepository::class);
        $this->app->bind(ImportJobRepositoryInterface::class, EloquentImportJobRepository::class);

        $this->app->bind(FootballDataGatewayInterface::class, static function (): FootballDataGatewayInterface {
            return config('football_data.mode') === 'live'
                ? app(HttpFootballDataGateway::class)
                : app(MockFootballDataGateway::class);
        });

        $this->app->singleton(RateLimiterInterface::class, static function (): RateLimiterInterface {
            /** @var CacheRepository $cache */
            $cache = Cache::store();

            return new RedisFootballDataRateLimiter($cache);
        });
    }

    public function boot(): void
    {
        Passport::tokensExpireIn(CarbonInterval::days(1));
        Passport::refreshTokensExpireIn(CarbonInterval::days(7));

        Event::listen(UserDeactivated::class, RevokeUserTokensOnDeactivation::class);
        Event::listen(CompetitionImported::class, [LogFootballDomainEvents::class, 'handleImported']);
        Event::listen(CompetitionImportQueued::class, [LogFootballDomainEvents::class, 'handleQueued']);
        Event::listen(CompetitionImportFailed::class, [LogFootballDomainEvents::class, 'handleFailed']);
    }
}
