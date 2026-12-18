<?php

namespace Wsmallnews\Support\Concerns;

use Illuminate\Support\Str;

/**
 * Registers one package config file under `config/sn/`.
 *
 * Callers keep the conventional `sn-{name}.php` filename and `sn.{name}`
 * config key; only the declaration stays in the provider.
 */
trait RegistersSnConfig
{
    /**
     * Merge the package default, let the host override it, and publish it to
     * `config/sn/{name}.php`.
     *
     * @param  string|null  $name  Config file suffix; defaults to the package name without `sn-`
     * @param  string|null  $key  Config key; defaults to `sn.{name}`
     */
    protected function registerSnConfig(?string $name = null, ?string $key = null): void
    {
        $name ??= Str::after(static::$name, 'sn-');
        $key ??= "sn.{$name}";

        $packageConfig = dirname($this->package->basePath()) . "/config/sn-{$name}.php";
        $hostConfig = config_path("sn/{$name}.php");

        $this->mergeConfigFrom($packageConfig, $key);

        if (is_file($hostConfig)) {
            $this->mergeConfigFrom($hostConfig, $key);
        }

        $this->publishes([$packageConfig => $hostConfig], "sn-{$name}-config");
    }
}
