<?php

namespace Wsmallnews\Support\Filament\Plugins;

use Filament\Contracts\Plugin;
use Filament\Panel;
use Wsmallnews\Support\Filament\Concerns\RegistersSites;

/**
 * Support's own panel resources are declared in the package/host config
 * (`sn.support.panel_register`) and registered through the same site/bundle
 * pipeline as the other packages' plugins. Site-configured Page/Composition
 * resources are deliberately not part of this plugin: site plugins register
 * them through SupportBundle so each module owns its module id and partition.
 */
class SupportPlugin implements Plugin
{
    use RegistersSites;

    public function getId(): string
    {
        return 'sn-support';
    }

    public function register(Panel $panel): void
    {
        $this->registerSiteComponents($panel);
    }

    public function boot(Panel $panel): void
    {
        //
    }

    public static function make(): static
    {
        return app(static::class);
    }

    public static function get(): static
    {
        /** @var static $plugin */
        $plugin = filament(app(static::class)->getId());

        return $plugin;
    }
}
