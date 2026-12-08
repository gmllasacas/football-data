<?php

namespace App\Providers;

use App\Infrastructure\Auth\CaslAbilityMapper;
use Illuminate\Support\ServiceProvider;

class HexagonalServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(CaslAbilityMapper::class);
    }

    public function boot(): void
    {
        //
    }
}
