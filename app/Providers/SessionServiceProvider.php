<?php

namespace App\Providers;

use App\Extensions\KSessionManager;
use App\Http\Middleware\StartSession;
use Illuminate\Contracts\Cache\Factory as CacheFactory;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Session\Middleware\StartSession as BaseStartSession;
use Illuminate\Support\ServiceProvider;

class SessionServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     *
     * @return void
     */
    public function register(): void
    {
        $this->app->singleton('session', function ($app) {
            return new KSessionManager($app);
        });

        $this->app->singleton(BaseStartSession::class, function ($app) {
            return new StartSession($app->make('session'), fn () => $app->make(CacheFactory::class));
        });
    }

    /**
     * Bootstrap any application services.
     *
     * @return void
     */
    public function boot(ConnectionInterface $connection)
    {
        // ...
    }
}
