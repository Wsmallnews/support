<?php

namespace Wsmallnews\Support;

use Filament\Facades\Filament;
use Filament\Panel;
use Filament\Support\Assets\AlpineComponent;
use Filament\Support\Assets\Asset;
use Filament\Support\Assets\Css;
use Filament\Support\Assets\Js;
use Filament\Support\Facades\FilamentAsset;
use Filament\Support\Facades\FilamentIcon;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Contracts\Auth\Middleware\AuthenticatesRequests;
use Illuminate\Contracts\Http\Kernel as HttpKernel;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Number;
use Illuminate\Support\Str;
use Livewire\Livewire;
use RalphJSmit\Livewire\Urls\Middleware\LivewireUrlsMiddleware;
use RuntimeException;
use Spatie\Activitylog\Support\Config as ActivitylogConfig;
use Spatie\LaravelPackageTools\Package;
use Spatie\LaravelPackageTools\PackageServiceProvider;
use Spatie\LaravelSettings\Events\SavingSettings;
use Spatie\LaravelSettings\Models\SettingsProperty;
use Wsmallnews\Support\Commands\ChangeBaseCurrencyCommand;
use Wsmallnews\Support\Commands\RunScheduledTasksCommand;
use Wsmallnews\Support\Commands\SupportInstallCommand;
use Wsmallnews\Support\Commands\SyncExchangeRatesCommand;
use Wsmallnews\Support\Commands\SyncPermissionsCommand;
use Wsmallnews\Support\Concerns\RegistersSnConfig;
use Wsmallnews\Support\Features\Composition\CompositionRegistry;
use Wsmallnews\Support\Features\Content\ContentRenderer;
use Wsmallnews\Support\Features\Content\ContentSanitizer;
use Wsmallnews\Support\Features\Exchange\ExchangeRateProviderManager;
use Wsmallnews\Support\Features\Feed\FeedRegistry;
use Wsmallnews\Support\Features\Modules\Module;
use Wsmallnews\Support\Features\Modules\ModuleRegistry;
use Wsmallnews\Support\Features\Money\CurrencyResolver;
use Wsmallnews\Support\Features\Money\Pricing\PriceableRegistry;
use Wsmallnews\Support\Features\Permission\PermissionGroup;
use Wsmallnews\Support\Features\Permission\PermissionManager;
use Wsmallnews\Support\Features\Permission\PermissionRegistry;
use Wsmallnews\Support\Features\Permission\PermissionSynchronizer;
use Wsmallnews\Support\Features\Search\SearchRegistry;
use Wsmallnews\Support\Features\Seo\Seo;
use Wsmallnews\Support\Features\Seo\SeoRegistry;
use Wsmallnews\Support\Features\Settlement\SettlementDriverRegistry;
use Wsmallnews\Support\Features\Site\FrontendRegistry;
use Wsmallnews\Support\Features\Site\SiteContext;
use Wsmallnews\Support\Features\Site\SiteRegistry;
use Wsmallnews\Support\Features\Site\SiteRouteRegistry;
use Wsmallnews\Support\Features\Sitemap\SitemapRegistry;
use Wsmallnews\Support\Helpers\ScheduleHelper;
use Wsmallnews\Support\Http\Middleware\ResolvePanelSiteContext;
use Wsmallnews\Support\Http\Middleware\ResolveSeo;
use Wsmallnews\Support\Http\Middleware\ResolveSiteContext;
use Wsmallnews\Support\Policies\PanelResourcePolicy;
use Wsmallnews\Support\Settings\Listeners\LogSettingsActivity;
use Wsmallnews\Support\Support\BuilderMacros;
use Wsmallnews\Support\Support\Utils as SupportUtils;
use Wsmallnews\Support\Tenant\Settings\Listeners\SavingSettingsAutoCreate;
use Wsmallnews\Support\Tenant\Settings\SettingsRepositoryGuard;

class SupportServiceProvider extends PackageServiceProvider
{
    use RegistersSnConfig;

    public static string $name = 'sn-support';

    public static string $viewNamespace = 'sn-support';

    public function configurePackage(Package $package): void
    {
        $package->name(static::$name)
            ->hasCommands($this->getCommands())
            ->hasMigrations($this->getMigrations())
            ->hasTranslations()
            ->hasViews(static::$viewNamespace);

        // Package routes; the route file itself decides which endpoints to register
        $package->hasRoutes($this->getRoutes());
    }

    public function packageRegistered(): void
    {
        $this->registerSnConfig();
        ModuleRegistry::register(new Module(
            id: static::$name,
            namespace: 'Wsmallnews\\Support',
            plugin: null,
        ));

        // Composition registry, keyed by module id
        $this->app->singleton(CompositionRegistry::class);

        // Shared content sanitizer / renderer behind the content Blade components
        $this->app->singleton(ContentSanitizer::class);
        $this->app->singleton(ContentRenderer::class);

        // Exchange rate providers: a startup registry (extend()) plus config-driven lookup
        $this->app->singleton(ExchangeRateProviderManager::class);

        // Request-scoped currencies of the current site's module (Octane-safe)
        $this->app->scoped(CurrencyResolver::class);

        // Priceable subjects registered by the packages that own them (filled while packages boot)
        $this->app->singleton(PriceableRegistry::class);

        // Scheduled task registry
        $this->app->singleton(ScheduledTaskRegistry::class);

        // Global search registry
        $this->app->singleton(SearchRegistry::class);

        // SEO site defaults, written once while sites are registered
        $this->app->singleton(SeoRegistry::class);

        // Request-scoped SEO of the current page, rebuilt by the sn-resolve-seo middleware
        $this->app->scoped(Seo::class);

        // Sitemap registry
        $this->app->singleton(SitemapRegistry::class);

        // RSS feed registry
        $this->app->singleton(FeedRegistry::class);

        // Site registry (one site per panel, filled while panels are constructed)
        $this->app->singleton(FrontendRegistry::class);
        $this->app->singleton(SiteRegistry::class);

        // Package-declared permission groups and the panel-aware permission manager
        $this->app->singletonIf(PermissionRegistry::class);
        $this->app->singleton(PermissionManager::class);
        $this->app->singleton(PermissionSynchronizer::class);

        // Per-site route extensions, keyed by module + module-defined slot
        $this->app->singleton(SiteRouteRegistry::class);
        $this->app->singleton(SettlementDriverRegistry::class);

        // Request-scoped site context (reset per request, Octane-safe)
        $this->app->scoped(SiteContext::class);

        // sn-resolve-seo:{module} rebuilds the page SEO context; a normal, non-persistent middleware
        $this->app['router']->aliasMiddleware('sn-resolve-seo', ResolveSeo::class);

        // Resolve the frontend site (and its tenant, when the site mode calls for one) into SiteContext
        $this->app['router']->aliasMiddleware('sn-resolve-site-context', ResolveSiteContext::class);

        // Runtime token overrides (config sn.support.theme), emitted with @snTheme
        Blade::directive('snTheme', function (): string {
            return '<?php echo \Wsmallnews\Support\Support\Theme::styles(); ?>';
        });

        // SEO tags for <head>, emitted with @snSeo
        Blade::directive('snSeo', function (): string {
            return '<?php echo app(\Wsmallnews\Support\Features\Seo\Seo::class)->render(); ?>';
        });

        // Per-site autodiscovery links, emitted with @snFeeds inside a site layout.
        // The module is explicit: @snFeeds(app(CmsPlugin::class)->getId()).
        Blade::directive('snFeeds', function (string $expression): string {
            $module = trim($expression);

            if ($module === '') {
                return "<?php echo ''; ?>";
            }

            return "<?php \$__snSite = app(\Wsmallnews\Support\Features\Site\SiteContext::class)->site();"
                . " echo \$__snSite === null ? '' : app(\Wsmallnews\Support\Features\Feed\FeedRegistry::class)->autodiscoveryTags({$module}, \$__snSite)->toHtml(); ?>";
        });

        // Analytics snippet, emitted with @snSeoAnalytics before </body>
        Blade::directive('snSeoAnalytics', function (): string {
            return '<?php echo app(\Wsmallnews\Support\Features\Seo\Seo::class)->renderAnalytics(); ?>';
        });

        // The one site hook on a panel: everything a site overrides is declared
        // inside this closure, so the panel chain stays readable and the site's
        // currency/tenancy validation runs once, after every panel is built.
        Panel::macro('snSite', function (\Closure $configure): Panel {
            app(SiteRegistry::class)->defer($this, $configure);

            return $this;
        });

        $this->app->booted(function (): void {
            app(SiteRegistry::class)->boot();
        });
    }

    public function packageBooted(): void
    {
        // 站点上下文必须先于认证中间件：未登录时认证中间件要拿当前站点生成登录地址。
        // Laravel 默认按 AuthenticatesRequests 接口把认证中间件提前，这里把站点解析插到它之前。
        $this->registerSiteContextPriority();

        // Plugin settings resolve rows through support's repositories; a
        // missing one only surfaces as a bare factory error later — fail at
        // boot instead.
        SettingsRepositoryGuard::assertRegistered();

        // Register morph aliases
        Relation::enforceMorphMap([
            'sn_sms_log' => SupportUtils::getSmsLogModel(),
            'sn_content' => SupportUtils::getContentModel(),
            'sn_scheduled_task' => SupportUtils::getScheduledTaskModel(),
            'sn_composition' => SupportUtils::getCompositionModel(),
            'sn_page' => SupportUtils::getPageModel(),
            'activity' => ActivitylogConfig::activityModel(),
            'settings' => SettingsProperty::class,
        ]);

        $registry = $this->app->make(PermissionRegistry::class);

        $registry->register(new PermissionGroup(
            module: static::$name,
            key: 'role',
            label: fn (): string => __('sn-support::permission.role.plural_model_label'),
            abilities: [
                'viewAny' => fn (): string => __('sn-support::permission.abilities.view_any'),
                'view' => fn (): string => __('sn-support::permission.abilities.view'),
                'create' => fn (): string => __('sn-support::permission.abilities.create'),
                'update' => fn (): string => __('sn-support::permission.abilities.update'),
                'delete' => fn (): string => __('sn-support::permission.abilities.delete'),
                'deleteAny' => fn (): string => __('sn-support::permission.abilities.delete_any'),
            ],
        ));

        $registry->register(PermissionGroup::crud(
            module: static::$name,
            key: 'activity_log',
            label: fn (): string => __('sn-support::activity.activity_log_resource.plural_model_label'),
            abilities: ['viewAny', 'view', 'delete', 'deleteAny', 'export', 'revert'],
        ));

        $registry->register(PermissionGroup::crud(
            module: static::$name,
            key: 'composition',
            label: fn (): string => __('sn-support::composition.resource.plural_model_label'),
            abilities: ['viewAny', 'view', 'create', 'update', 'delete', 'deleteAny', 'restore', 'restoreAny', 'forceDelete', 'forceDeleteAny', 'reorder'],
        ));

        $registry->register(PermissionGroup::crud(
            module: static::$name,
            key: 'page',
            label: fn (): string => __('sn-support::page.resource.plural_model_label'),
            abilities: ['viewAny', 'view', 'create', 'update', 'delete', 'deleteAny', 'restore', 'restoreAny', 'forceDelete', 'forceDeleteAny', 'reorder'],
        ));

        $registry->register(PermissionGroup::crud(
            module: static::$name,
            key: 'exchange_rate',
            label: fn (): string => __('sn-support::exchange_rate.resource.plural_model_label'),
        ));

        $registry->register(PermissionGroup::crud(
            module: static::$name,
            key: 'scheduled_task',
            label: fn (): string => __('sn-support::scheduled_task.resource.plural_model_label'),
            abilities: ['viewAny', 'view', 'delete', 'deleteAny'],
        ));

        $registry->register(PermissionGroup::crud(
            module: static::$name,
            key: 'currency_pricing',
            label: fn (): string => __('sn-support::currency_pricing.resource.plural_model_label'),
            abilities: ['viewAny', 'view', 'update'],
        ));

        // Log setting changes
        Event::listen(
            SavingSettings::class,
            LogSettingsActivity::class,
        );

        // Create missing settings rows automatically (platform and tenant repositories alike)
        Event::listen(
            SavingSettings::class,
            SavingSettingsAutoCreate::class,
        );

        // Every model without a package/host policy falls back to the generic
        // panel resource policy; conventional Policies/* classes still win.
        Gate::guessPolicyNamesUsing(function (string $class): array {
            $conventional = Str::replaceFirst('Models', 'Policies', $class) . 'Policy';

            if (class_exists($conventional)) {
                return [$conventional];
            }

            if (class_exists($class) && is_subclass_of($class, Model::class)) {
                return [PanelResourcePolicy::class];
            }

            return [];
        });

        // Permissions need explicit teams once several panels (or any tenant
        // panel) exist. The published config is the source of truth; only the
        // install/publish bootstrap commands are allowed before it exists.
        $this->app->booted(function (): void {
            $this->assertPermissionTeamsConfiguration();
        });

        // Register the builder macros
        BuilderMacros::register();

        // Asset Registration
        FilamentAsset::register(
            $this->getAssets(),
            $this->getAssetPackageName()
        );

        FilamentAsset::registerScriptData(
            $this->getScriptData(),
            $this->getAssetPackageName()
        );

        // Icon Registration
        FilamentIcon::register($this->getIcons());

        // Handle Stubs
        if (app()->runningInConsole()) {
            foreach (app(Filesystem::class)->files(__DIR__ . '/../stubs/') as $file) {
                $this->publishes([
                    $file->getRealPath() => base_path("stubs/support/{$file->getFilename()}"),
                ], 'support-stubs');
            }
        }

        // Site context middleware must survive Livewire updates: the frontend
        // resolver binds frontend + tenant, the panel resolver binds site + tenant.
        Livewire::addPersistentMiddleware([
            ResolveSiteContext::class,
            ResolvePanelSiteContext::class,
            // Record route history
            LivewireUrlsMiddleware::class,
        ]);

        // Register the Livewire namespace, so src/Livewire is auto-discovered
        Livewire::addNamespace(
            namespace: 'sn-support',
            classNamespace: 'Wsmallnews\Support\Livewire'
        );

        // A misshapen currency list must fail at boot, not at the first conversion.
        CurrencyResolver::assertSystemConfig();

        // Grouped numbers (Number::format) follow the app locale. Money is always formatted with
        // an explicit currency and locale through MoneyManager, so no global currency is set.
        Number::useLocale(config('app.locale'));

        // Register scheduled tasks; the frequency comes from sn.support.scheduler
        if (SupportUtils::getSchedulerConfig('enabled', true)) {
            $schedulerConfig = [
                'frequency' => SupportUtils::getSchedulerConfig('frequency', 'everyMinute'),
                'without_overlapping' => SupportUtils::getSchedulerConfig('without_overlapping', true),
                'overlapping_expire_minutes' => SupportUtils::getSchedulerConfig('overlapping_expire_minutes', 5),
            ];

            $this->callAfterResolving(Schedule::class, function (Schedule $schedule) use ($schedulerConfig) {
                $task = $schedule->command('sn-support:run-scheduled-tasks');
                ScheduleHelper::configure($task, $schedulerConfig);
            });
        }

        // Exchange rate sync; the frequency belongs to the default provider's feed
        if (SupportUtils::getExchangeConfig('schedule', true)) {
            $provider = (string) SupportUtils::getExchangeConfig('default', 'ecb');
            $exchangeConfig = [
                'frequency' => SupportUtils::getExchangeConfig("providers.{$provider}.frequency", 'dailyAt:08:00'),
                'without_overlapping' => true,
                'overlapping_expire_minutes' => 10,
            ];

            $this->callAfterResolving(Schedule::class, function (Schedule $schedule) use ($exchangeConfig) {
                $task = $schedule->command('sn-support:exchange-rate:sync');
                ScheduleHelper::configure($task, $exchangeConfig);
            });
        }
    }

    /**
     * 站点解析中间件必须先于任何实现 AuthenticatesRequests 的认证中间件执行。
     * 优先级落在包内注册，宿主无需配置 bootstrap/app.php。
     */
    protected function registerSiteContextPriority(): void
    {
        $register = function (object $kernel): void {
            if (method_exists($kernel, 'addToMiddlewarePriorityBefore')) {
                $kernel->addToMiddlewarePriorityBefore(
                    AuthenticatesRequests::class,
                    ResolveSiteContext::class,
                );
            }
        };

        if ($this->app->resolved(HttpKernel::class)) {
            $register($this->app->make(HttpKernel::class));

            return;
        }

        $this->app->afterResolving(HttpKernel::class, $register);
    }

    /**
     * Permissions need explicit teams once several panels (or any tenant
     * panel) exist. Only install/publish bootstrap commands are exempt before
     * config/permission.php has been published.
     */
    public function assertPermissionTeamsConfiguration(): void
    {
        $panels = Filament::getPanels();
        $tenantPanelIds = array_values(array_filter(
            array_keys($panels),
            fn (string $id): bool => $panels[$id]->hasTenancy(),
        ));

        if (count($panels) <= 1 && $tenantPanelIds === []) {
            return;
        }

        if (config('permission.teams') === true) {
            return;
        }

        if ($this->isPermissionBootstrapCommand()) {
            return;
        }

        $configState = is_file(config_path('permission.php'))
            ? '[teams => false]'
            : 'is not published';

        throw new RuntimeException(
            "sn-support requires config/permission.php [teams => true] when more than one panel or any tenant panel is registered. config/permission.php {$configState}. "
            . 'Registered panels: [' . implode(', ', array_keys($panels)) . '].'
        );
    }

    protected function isPermissionBootstrapCommand(): bool
    {
        if (! $this->app->runningInConsole()) {
            return false;
        }

        $argv = $_SERVER['argv'] ?? [];
        $command = null;

        foreach (array_slice($argv, 1) as $argument) {
            if (is_string($argument) && $argument !== '' && ! str_starts_with($argument, '-')) {
                $command = $argument;

                break;
            }
        }

        if (! is_string($command)) {
            return false;
        }

        return $command === 'vendor:publish'
            || $command === 'package:discover'
            || str_ends_with($command, ':install');
    }

    protected function getAssetPackageName(): ?string
    {
        return 'wsmallnews/support';
    }

    /**
     * @return array<Asset>
     */
    protected function getAssets(): array
    {
        return [
            Js::make('sn-support-index', __DIR__ . '/../resources/dist/index.js'),

            AlpineComponent::make('sn-support-components-lightbox', __DIR__ . '/../resources/dist/components/lightbox.js'),
            AlpineComponent::make('sn-support-components-number-stepper', __DIR__ . '/../resources/dist/components/number-stepper.js'),
            AlpineComponent::make('sn-support-components-swiper', __DIR__ . '/../resources/dist/components/swiper.js'),
            Css::make('sn-support-components-lightbox', __DIR__ . '/../resources/dist/components/lightbox.css')->loadedOnRequest(),
            Css::make('sn-support-components-swiper', __DIR__ . '/../resources/dist/components/swiper.css')->loadedOnRequest(),
            // Css::make('support-styles', __DIR__ . '/../resources/dist/support.css'),

            // AlpineComponent::make('support', __DIR__ . '/../resources/dist/components/support.js'),
            // Js::make('support-scripts', __DIR__ . '/../resources/dist/support.js'),
        ];
    }

    /**
     * @return array<class-string>
     */
    protected function getCommands(): array
    {
        return [
            SupportInstallCommand::class,
            RunScheduledTasksCommand::class,
            SyncExchangeRatesCommand::class,
            ChangeBaseCurrencyCommand::class,
            SyncPermissionsCommand::class,
        ];
    }

    /**
     * @return array<string>
     */
    protected function getIcons(): array
    {
        return [];
    }

    /**
     * @return array<string>
     */
    protected function getRoutes(): array
    {
        return ['web'];
    }

    /**
     * @return array<string, mixed>
     */
    protected function getScriptData(): array
    {
        return [];
    }

    /**
     * @return array<string>
     */
    protected function getMigrations(): array
    {
        return [
            // 'create_sn_sms_logs_table',
            'create_teams_table',
            'create_sn_site_settings_table',
            'create_sn_contents_table',
            'create_sn_scheduled_tasks_table',
            'create_sn_compositions_table',
            'create_sn_pages_table',
            'create_sn_exchange_rates_table',
            'create_sn_exchange_rate_histories_table',
            'create_sn_prices_table',
            'add_teams_fields_to_activity_log_table',
        ];
    }
}
