<?php

namespace Wsmallnews\Support\Features\Permission;

use Closure;
use Illuminate\Support\Str;

/**
 * Permission group declared by the package that owns a subject.
 *
 * The package supplies the ability map and labels; the node name is derived
 * here from the panel site, package module and registration partition so a
 * resource mounted in several partitions gets one set of nodes per partition.
 */
final class PermissionGroup
{
    /**
     * @param  array<string, string|Closure>  $abilities  ability (camelCase) => label or label closure
     */
    public function __construct(
        public readonly string $module,
        public readonly string $key,
        public readonly string | Closure $label,
        public readonly array $abilities,
    ) {}

    public function getLabel(): string
    {
        return $this->evaluate($this->label);
    }

    /** @return array<string, string> */
    public function getAbilities(): array
    {
        $abilities = [];

        foreach ($this->abilities as $ability => $label) {
            $abilities[$ability] = $this->evaluate($label);
        }

        return $abilities;
    }

    public function hasAbility(string $ability): bool
    {
        return array_key_exists($ability, $this->abilities);
    }

    public static function crud(
        string $module,
        string $key,
        string | Closure $label,
        array $abilities = ['viewAny', 'view', 'create', 'update', 'delete', 'deleteAny'],
    ): self {
        $labels = [];

        foreach ($abilities as $ability) {
            $translationKey = Str::snake($ability);
            $labels[$ability] = fn (): string => __("sn-support::permission.abilities.{$translationKey}");
        }

        return new self($module, $key, $label, $labels);
    }

    public function node(string $ability, string $site, string $partition): string
    {
        return self::nodeName($ability, $site, $this->module, $partition, $this->key);
    }

    public static function nodeName(string $ability, string $site, string $module, string $partition, string $group): string
    {
        return implode(':', [Str::studly($ability), $site, $module, $partition, $group]);
    }

    protected function evaluate(string | Closure $value): string
    {
        return $value instanceof Closure ? (string) $value() : $value;
    }
}
