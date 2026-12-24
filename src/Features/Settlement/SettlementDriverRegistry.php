<?php

namespace Wsmallnews\Support\Features\Settlement;

use Closure;
use Wsmallnews\Support\Contracts\SettlementDriver;
use Wsmallnews\Support\Exceptions\SupportException;

/** Process-wide registry of settlement drivers, keyed by driver code. */
class SettlementDriverRegistry
{
    /** @var array<string, Closure|string> */
    protected array $drivers = [];

    public function extend(string $code, Closure | string $creator): void
    {
        $this->drivers[$code] = $creator;
    }

    public function has(string $code): bool
    {
        return isset($this->drivers[$code]);
    }

    public function get(string $code): SettlementDriver
    {
        $creator = $this->drivers[$code] ?? null;

        if ($creator === null) {
            throw new SupportException("Settlement driver [{$code}] is not registered.");
        }

        $driver = $creator instanceof Closure ? $creator($code) : app($creator);

        if (! $driver instanceof SettlementDriver) {
            throw new SupportException("Settlement driver [{$code}] does not implement SettlementDriver.");
        }

        return $driver;
    }

    /** @return array<string, SettlementDriver> */
    public function all(): array
    {
        $drivers = [];

        foreach (array_keys($this->drivers) as $code) {
            $drivers[$code] = $this->get($code);
        }

        return $drivers;
    }
}
