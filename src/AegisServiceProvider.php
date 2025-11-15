<?php

declare(strict_types=1);

namespace Aegis;

use Illuminate\Routing\Router;
use Illuminate\Support\ServiceProvider;
use Aegis\\Console\InstallAegisCommand;
use Aegis\\Middleware\CheckIpReputation;
use Aegis\\Middleware\LogFingerprint;
use Aegis\\Middleware\SanitizeInput;
use Aegis\\Middleware\SecureHeaders;
use Aegis\\Middleware\SuspiciousBehaviorThrottle;
use Aegis\\Services\IpReputationService;
use Aegis\\Services\SuspiciousBehaviorService;
use Aegis\\Services\TokenService;

class AegisServiceProvider extends ServiceProvider
{
    /**
     * Register services.
     */
    public function register(): void
    {
        // Merge package configuration
        $this->mergeConfigFrom(
            __DIR__.'/../config/aegis.php',
            'aegis'
        );

        // Register singleton services
        $this->app->singleton(IpReputationService::class, function ($app) {
            return new IpReputationService(
                config('aegis.ip_reputation')
            );
        });

        $this->app->singleton(SuspiciousBehaviorService::class, function ($app) {
            return new SuspiciousBehaviorService(
                config('aegis.suspicious_behavior')
            );
        });

        $this->app->singleton(TokenService::class, function ($app) {
            return new TokenService(
                config('aegis.tokens')
            );
        });

        // Register the AegisManager singleton for Facade access
        $this->app->singleton('Aegis', function ($app) {
            return new AegisManager($app);
        });
    }

    /**
     * Bootstrap services.
     */
    public function boot(Router $router): void
    {
        // Register console commands and publishable assets
        if ($this->app->runningInConsole()) {
            $this->commands([
                InstallAegisCommand::class,
            ]);

            // Publish configuration
            $this->publishes([
                __DIR__.'/../config/aegis.php' => config_path('aegis.php'),
            ], 'config');

            // Publish migrations
            $this->publishes([
                __DIR__.'/../database/migrations' => database_path('migrations'),
            ], 'migrations');
        }

        // Load package migrations
        $this->loadMigrationsFrom(__DIR__.'/../database/migrations');

        // Bind middleware to route groups
        $this->bindMiddleware($router);
    }

    /**
     * Bind middleware to route groups based on configuration.
     */
    protected function bindMiddleware(Router $router): void
    {
        // Check if package is enabled
        if (!config('aegis.enabled', true)) {
            return;
        }

        // Check if auto middleware injection is enabled
        if (!config('aegis.auto_middleware.enabled', true)) {
            return;
        }

        // Inject middleware into web group
        $webMiddleware = config('aegis.auto_middleware.web', []);
        foreach ($webMiddleware as $middleware) {
            $router->pushMiddlewareToGroup('web', $middleware);
        }

        // Inject middleware into api group
        $apiMiddleware = config('aegis.auto_middleware.api', []);
        foreach ($apiMiddleware as $middleware) {
            $router->pushMiddlewareToGroup('api', $middleware);
        }

        // Register route middleware aliases
        $router->aliasMiddleware('shield.sanitize', SanitizeInput::class);
        $router->aliasMiddleware('shield.headers', SecureHeaders::class);
        $router->aliasMiddleware('shield.ip', CheckIpReputation::class);
        $router->aliasMiddleware('shield.behavior', SuspiciousBehaviorThrottle::class);
        $router->aliasMiddleware('shield.fingerprint', LogFingerprint::class);
    }
}

