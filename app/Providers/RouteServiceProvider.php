<?php

namespace App\Providers;

use App\Facades\Domain;
use App\Http\Controllers\Api\v1\HealthController;
use App\Http\Middleware\LastCampaign;
use App\Models\Campaign;
use App\Models\EntityType;
use App\Models\Plugin;
use App\Models\Tier;
use App\Models\UserValidation;
use Illuminate\Foundation\Support\Providers\RouteServiceProvider as ServiceProvider;
use Illuminate\Routing\Route as RoutingRoute;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\URL;

class RouteServiceProvider extends ServiceProvider
{
    /**
     * This namespace is applied to your controller routes.
     *
     * In addition, it is set as the URL generator's root namespace.
     *
     * @var string
     */
    protected $namespace = 'App\Http\Controllers';

    public const HOME = '/';

    /**
     * Define your route model bindings, pattern filters, etc.
     */
    public function boot(): void
    {
        parent::boot();

        Route::model('plugin', Plugin::class);
        Route::model('tier', Tier::class);

        // This is important, ensures only campaigns the user has access get injected in the route model binding.
        Route::bind('campaign', function (string $value) {
            if (Domain::isCustom()) {
                $customCampaign = Domain::customCampaign();
                $matchesKey = $customCampaign !== null
                    && ! $customCampaign->trashed()
                    && ($customCampaign->isPublic() || $customCampaign->isUnlisted())
                    && (is_numeric($value)
                        ? (int) $value === $customCampaign->id
                        : $value === $customCampaign->slug);

                abort_unless($matchesKey, 404);

                URL::defaults(['campaign' => $customCampaign->getRouteKey()]);

                return $customCampaign;
            }

            $campaign = Campaign::acl($value)->firstOrFail();
            URL::defaults(['campaign' => $campaign->getRouteKey()]);

            return $campaign;
        });

        URL::formatHostUsing(function (string $root, ?RoutingRoute $route = null): string {
            if ($route === null || $route->getDomain() !== null) {
                return $root;
            }

            if (Domain::isCustom()) {
                if (Domain::isCustomDomainRoute($route)) {
                    return $root;
                }

                return Domain::appBaseUrl();
            }

            if (! Domain::apiUsesPrefix() && request()->host() === Domain::api()) {
                return Domain::appBaseUrl();
            }

            return $root;
        });
        Route::model('entityType', EntityType::class);
        Route::model('userValidation', UserValidation::class);
    }

    /**
     * Define the routes for the application.
     */
    public function map()
    {
        $this->api()
            ->web()
            ->campaign()
            ->settings()
            ->auth()
            ->webhooks()
            ->vendor();
    }

    /**
     * Define the general "web" routes for the application.
     *
     * These routes all receive session state, CSRF protection, etc.
     */
    protected function web(): self
    {
        Route::middleware(['web', 'adless'])
            ->namespace($this->namespace)
            ->group([
                base_path('routes/web.php'),
                base_path('routes/web-i18n.php'),
            ]);

        return $this;
    }

    /**
     * Define the "api" routes for the application.
     */
    protected function api(): self
    {
        $usePrefix = Domain::apiUsesPrefix();
        $domain = $usePrefix ? '' : Domain::api();
        $prefix = $usePrefix ? 'api' : null;

        Route::domain($domain)
            ->prefix($prefix)
            ->namespace($this->namespace)
            ->get('/health', [HealthController::class, 'index']);

        Route::domain($domain)
            ->name('api.')
            ->prefix($prefix)
            ->middleware('api')
            ->namespace($this->namespace)
            ->group(base_path('routes/api.php'));

        return $this;
    }

    /**
     * Define the "campaign" routes for everything in a campaign
     */
    protected function campaign(): self
    {
        Route::middleware(['web', LastCampaign::class])
            ->namespace($this->namespace)
            ->prefix('w/{campaign}')
            ->group(function (): void {
                foreach (['campaign', 'entities', 'bulks', 'search'] as $routes) {
                    require base_path("routes/campaigns/{$routes}.php");
                }
            });

        return $this;
    }

    /**
     * Define the "profile" routes of a user
     */
    protected function settings(): self
    {
        Route::middleware(['web', 'adless'])
            ->prefix('settings')
            ->namespace($this->namespace)
            ->group(base_path('routes/settings.php'));

        return $this;
    }

    /**
     * Define the "auth" routes for login, logout, lost password etc
     */
    protected function auth(): self
    {
        Route::middleware(['web', 'adless'])
            ->namespace('App\Http\Controllers')
            ->group(base_path('routes/auth.php'));

        return $this;
    }

    protected function vendor(): self
    {
        Route::middleware(['minimum'])
            ->namespace('\App\Http\Controllers')
            ->group(base_path('routes/vendor.php'));

        return $this;
    }

    protected function webhooks(): self
    {
        Route::middleware(['webhooks'])
            ->namespace($this->namespace)
            ->group(base_path('routes/webhooks.php'));

        return $this;
    }
}
