<?php

namespace App\Providers;

use App\Auth\PassportTokenGuard;
use App\Facades\CampaignLocalization;
use App\Http\Validators\HashValidator;
use App\Jobs\Search\MakeSearchable;
use App\Models\User;
use App\Renderers\DatagridRenderer;
use App\Services\AttributeMentionService;
use App\Services\Auth\DeviceService;
use App\Services\Auth\IpResolver;
use App\Services\BreadcrumbService;
use App\Services\Caches\AdCacheService;
use App\Services\Caches\CampaignCacheService;
use App\Services\Caches\UserCacheService;
use App\Services\Campaign\EntityTypeRegistry;
use App\Services\Campaign\Import\ImportIdMapper;
use App\Services\Campaign\LocalisationService;
use App\Services\Campaign\ModuleService;
use App\Services\DashboardService;
use App\Services\DomainService;
use App\Services\Entity\ColumnDefinitionService;
use App\Services\Entity\LoggerService;
use App\Services\ImagesService;
use App\Services\LimitService;
use App\Services\Logs\ApiLogService;
use App\Services\Logs\UserLoggerService;
use App\Services\Mentions\MentionEditorRenderer;
use App\Services\Mentions\MentionRenderer;
use App\Services\Mentions\MentionRepository;
use App\Services\MentionsService;
use App\Services\Permissions\EntityPermission;
use App\Services\Permissions\PermissionService;
use App\Services\Permissions\RolePermission;
use App\Services\TOC\TocSlugify;
use App\Services\Tracking\DatalayerService;
use App\View\Composers\EntryWorkspaceComposer;
use Exception;
use Illuminate\Contracts\Encryption\Encrypter;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Laravel\Cashier\Cashier;
use Laravel\Passport\ClientRepository;
use Laravel\Passport\Passport;
use Laravel\Passport\PassportUserProvider;
use Laravel\Scout\Scout;
use League\OAuth2\Server\ResourceServer;
use Livewire\Livewire;
use Symfony\Component\Console\Exception\InvalidOptionException;
use Symfony\Component\Process\Process;
use TOC\MarkupFixer;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->scoped(AdCacheService::class);
        $this->app->scoped(ApiLogService::class);
        $this->app->scoped(AttributeMentionService::class);
        $this->app->scoped(BreadcrumbService::class);
        $this->app->scoped(CampaignCacheService::class);
        $this->app->scoped(ColumnDefinitionService::class);
        $this->app->scoped(DashboardService::class);
        $this->app->scoped(DeviceService::class);
        $this->app->scoped(DomainService::class);
        $this->app->scoped(EntityPermission::class);
        $this->app->scoped(EntityTypeRegistry::class);
        $this->app->scoped(ImportIdMapper::class);
        $this->app->scoped(LimitService::class);
        $this->app->scoped(ModuleService::class);
        $this->app->scoped(PermissionService::class);
        $this->app->scoped(RolePermission::class);
        $this->app->scoped(UserCacheService::class);

        $this->app->scoped(DatagridRenderer::class, function () {
            $service = new DatagridRenderer;
            if (CampaignLocalization::hasCampaign()) {
                $service->campaign(CampaignLocalization::getCampaign());
            }

            return $service;
        });

        $this->app->singleton(LocalisationService::class, function ($app) {
            $service = new LocalisationService;
            $service->request($app->make(Request::class));

            return $service;
        });

        $this->app->singleton(DatalayerService::class, function ($app) {
            $service = new DatalayerService;
            $service->request($app->make(Request::class));

            return $service;
        });

        $this->app->singleton(LoggerService::class, function () {
            $s = new LoggerService;
            if (auth()->check()) {
                $s->user(auth()->user());
            }

            return $s;
        });

        $this->app->singleton(ImagesService::class, function ($app) {
            $service = new ImagesService;
            if (CampaignLocalization::hasCampaign()) {
                $service->campaign(CampaignLocalization::getCampaign());
            }
            $service->request($app->make(Request::class));

            return $service;
        });

        $this->app->singleton(MentionsService::class, function () {
            $repository = new MentionRepository;
            $service = new MentionsService(
                new MarkupFixer(null, new TocSlugify),
                $repository,
                new MentionRenderer($repository),
                new MentionEditorRenderer($repository),
            );
            if (CampaignLocalization::hasCampaign()) {
                $service->campaign(CampaignLocalization::getCampaign());
            }

            return $service;
        });

        $this->app->singleton(UserLoggerService::class, fn ($app) => new UserLoggerService($app->make(IpResolver::class)));

        $this->app->alias(AdCacheService::class, 'adcache');
        $this->app->alias(CampaignCacheService::class, 'campaigncache');
        $this->app->alias(LocalisationService::class, 'campaignlocalization');
        $this->app->alias(DatagridRenderer::class, 'datagrid');
        $this->app->alias(DatalayerService::class, 'datalayer');
        $this->app->alias(LoggerService::class, 'entitylogger');
        $this->app->alias(ImagesService::class, 'images');
        $this->app->alias(MentionsService::class, 'mentions');
        $this->app->alias(ModuleService::class, 'module');
        $this->app->alias(PermissionService::class, 'permissions');
        $this->app->alias(UserLoggerService::class, 'user_logger');
        $this->app->alias(UserCacheService::class, 'usercache');
    }

    /**
     * Bootstrap any application services.
     *
     * @return void
     */
    public function boot()
    {
        // Fix setups for utf8_mb4 mysql strings (emoji support)
        Schema::defaultStringLength(191);
        View::composer('entities.forms._workspace', EntryWorkspaceComposer::class);

        Passport::$clientUuids = false;
        Passport::authorizationView('vendor.passport.authorize');

        Auth::viaRequest('null', fn () => null);

        // Override Passport's TokenGuard to fix a false positive in 13.7 where
        // personal access tokens are rejected when user ID == client ID.
        Auth::resolved(function ($auth): void {
            $auth->extend('passport', fn ($app, $name, array $config) => tap(
                new PassportTokenGuard(
                    app(ResourceServer::class),
                    new PassportUserProvider(Auth::createUserProvider($config['provider']), $config['provider']),
                    app(ClientRepository::class),
                    app(Encrypter::class),
                    app('request'),
                ),
                fn ($guard) => app()->refresh('request', $guard, 'setRequest')
            ));
        });

        $this->registerDevelopWarning();
        $this->bootWeb();
        Cashier::useCustomerModel(User::class);
        Scout::makeSearchableUsing(MakeSearchable::class);

        if (config('app.lazy')) {
            Model::preventLazyLoading();
        }

        Validator::resolver(function ($translator, $data, $rules, $messages) {
            return new HashValidator($translator, $data, $rules, $messages);
        });

        Livewire::setUpdateRoute(function ($handle) {
            return Route::post('/livewire/update/{campaign?}', $handle)->middleware('web');
        });
    }

    protected function registerDevelopWarning()
    {
        if (! app()->runningInConsole()) {
            return;
        }
        if (config('app.ignore_develop_warning')) {
            return;
        }

        $path = base_path();
        $command = 'git symbolic-ref -q --short HEAD || git describe --tags --exact-match';
        if (class_exists('\Symfony\Component\Process\Process')) {
            try {
                // @phpstan-ignore-next-line
                if (method_exists(Process::class, 'fromShellCommandline')) {
                    $process = Process::fromShellCommandline($command, $path);
                } else {
                    $process = new Process([$command], $path);
                }

                $process->mustRun();
                $output = $process->getOutput();
            } catch (Exception $e) {
                // Silence errors
            }
        }

        if (! empty($output) && Str::startsWith($output, 'develop')) {
            throw new InvalidOptionException(
                "CONFIGURATION WARNING\n" .
                "You are currently running Kanka on the unstable @develop branch. This is unstable and WILL RESULT IN DATA LOSS.\n" .
                "If this isn't a mistake, add `APP_IGNORE_DEVELOP_WARNING=true` to your .env file."
            );
        }
    }

    protected function bootWeb(): void
    {
        if (app()->runningInConsole() && ! app()->runningUnitTests()) {
            return;
        }

        // In production, we want URLs to be HTTPS for pagination and redirects
        if ($this->app->isProduction() || $this->app->environment('qa')) {
            \URL::forceScheme('https');
        }

        if (request()->has('_debug_perm') && config('app.debug')) {
            DB::listen(function ($query) {
                $sql = $query->sql;
                foreach ($query->bindings as $key => $binding) {
                    $sql = preg_replace('/\?/', "'{$binding}'", $sql, 1);
                }
                dump($sql);
            });
        }
    }
}
