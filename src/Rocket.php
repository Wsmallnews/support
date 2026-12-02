<?php

namespace Wsmallnews\Support;

use ArrayAccess;
use Illuminate\Support\Collection;
use JsonSerializable;

/**
 * Three-stage pipeline payload: params (read-only input), radars (mutable intermediates) and
 * payloads (final results). Never serialise a whole Rocket: radars may hold Eloquent models.
 */
class Rocket implements ArrayAccess, JsonSerializable
{
    protected array $params = [];

    protected array $radars = [];

    protected ?Collection $payloads = null;

    public function getParams(): array
    {
        return $this->params;
    }

    public function getParam(string $name, mixed $default = null): mixed
    {
        return $this->params[$name] ?? $default;
    }

    public function setParams(array $params): static
    {
        $this->params = $params;

        return $this;
    }

    /** Dot notation is allowed, mirroring setRadar(). */
    public function getRadar(string $key, mixed $default = null): mixed
    {
        return data_get($this->radars, $key) ?? $default;
    }

    public function getRadars(): array
    {
        return $this->radars;
    }

    /**
     * Write one radar (dot notation allowed), or a batch of top-level radars.
     *
     * @param  string|array<string, mixed>  $key
     */
    public function setRadar(string | array $key, mixed $value = null): static
    {
        if (is_string($key)) {
            data_set($this->radars, $key, $value);

            return $this;
        }

        $this->radars = array_merge($this->radars, $key);

        return $this;
    }

    public function getPayload(string $name, mixed $default = null): mixed
    {
        return $this->payloads[$name] ?? $default;
    }

    public function getPayloads(): ?Collection
    {
        return $this->payloads;
    }

    public function setPayloads(array $payloads): static
    {
        $this->payloads = collect($payloads);

        return $this;
    }

    /** @param  array<string, mixed>  $payloads */
    public function mergePayloads(array $payloads): static
    {
        $this->payloads = $this->payloads
            ? $this->payloads->merge($payloads)
            : collect($payloads);

        return $this;
    }

    /** Array access proxies to payloads. */
    public function offsetExists(mixed $offset): bool
    {
        return $this->payloads?->offsetExists($offset) ?? false;
    }

    public function offsetGet(mixed $offset): mixed
    {
        return $this->offsetExists($offset) ? $this->payloads->offsetGet($offset) : null;
    }

    public function offsetSet(mixed $offset, mixed $value): void
    {
        $this->payloads ??= new Collection;
        $this->payloads->offsetSet($offset, $value);
    }

    public function offsetUnset(mixed $offset): void
    {
        if ($this->payloads?->offsetExists($offset)) {
            $this->payloads->offsetUnset($offset);
        }
    }

    /** Serialise all three stages for debugging or logging. */
    public function jsonSerialize(): array
    {
        return [
            'params' => $this->params,
            'radars' => $this->radars,
            'payloads' => $this->payloads,
        ];
    }
}
