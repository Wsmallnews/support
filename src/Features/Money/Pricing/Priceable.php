<?php

namespace Wsmallnews\Support\Features\Money\Pricing;

use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Wsmallnews\Support\Exceptions\SupportException;

/**
 * A pricing subject: the model listed on the currency pricing page (a product, an extra group),
 * with the price groups beneath it and the closures that tell support what to show.
 *
 * Base amounts of the subject's fields are site default currency amounts: the command that changes
 * a site's default currency converts every registered column.
 */
final class Priceable
{
    /**
     * @param  class-string<Model>  $model  Subject model
     * @param  Closure | null  $label  fn (Model $subject): string, the row title on the list
     * @param  Closure | null  $query  fn (Builder $query): Builder, the list query (which subjects, order)
     * @param  Closure | null  $editQuery  fn (Builder $query): Builder, the query loading one subject for editing (with its relations)
     * @param  PriceGroup[]  $groups  Price groups, keyed by relation name or "self"
     */
    public function __construct(
        public readonly string $model,
        public readonly ?Closure $label = null,
        public readonly ?Closure $query = null,
        public readonly ?Closure $editQuery = null,
        public readonly array $groups = [],
    ) {}

    /** @param  class-string<Model>  $model */
    public static function make(string $model): self
    {
        return new self($model);
    }

    public function label(Closure $label): self
    {
        return new self($this->model, $label, $this->query, $this->editQuery, $this->groups);
    }

    public function query(Closure $query): self
    {
        return new self($this->model, $this->label, $query, $this->editQuery, $this->groups);
    }

    public function editQuery(Closure $editQuery): self
    {
        return new self($this->model, $this->label, $this->query, $editQuery, $this->groups);
    }

    /**
     * @param  PriceGroup[]  $groups
     *
     * @throws SupportException when a group is not a PriceGroup or none is given
     */
    public function groups(array $groups): self
    {
        $keyed = [];

        foreach ($groups as $group) {
            if (! $group instanceof PriceGroup) {
                throw new SupportException("Priceable [{$this->model}] groups must be PriceGroup instances.");
            }

            $keyed[$group->key()] = $group;
        }

        if ($keyed === []) {
            throw new SupportException("Priceable [{$this->model}] needs at least one price group.");
        }

        return new self($this->model, $this->label, $this->query, $this->editQuery, $keyed);
    }

    public function group(string $key): ?PriceGroup
    {
        return $this->groups[$key] ?? null;
    }

    public function resolveLabel(Model $subject): string
    {
        return $this->label !== null ? (string) ($this->label)($subject) : $subject->getKey();
    }

    public function applyListQuery(Builder $query): Builder
    {
        return $this->query !== null ? ($this->query)($query) : $query->latest($query->getModel()->getKeyName());
    }

    public function applyEditQuery(Builder $query): Builder
    {
        return $this->editQuery !== null ? ($this->editQuery)($query) : $query;
    }

    /** Relation names of the groups below the subject (the "self" group excluded). */
    public function relations(): array
    {
        return collect($this->groups)->filter(fn (PriceGroup $group): bool => $group->relation !== null)->pluck('relation')->all();
    }
}
