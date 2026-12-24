<?php

namespace Wsmallnews\Support\Livewire\Concerns;

use Illuminate\Database\Eloquent\Model;
use Wsmallnews\Support\Exceptions\InvalidScopeException;

/**
 * Resolves the container type of a site tree (category, navigation) and
 * guarantees that the container and its rows share one data space.
 *
 * The host component owns the partition through typePartition(); the default is
 * the component's own partition, so a component that is not a partition owner
 * needs no wiring. The type is resolved at most once per request and never
 * enters the Livewire snapshot, so a widget update does not carry a whole model
 * back and forth.
 */
trait HasScopedType
{
    protected ?Model $resolvedType = null;

    /** Container model class of this tree. */
    abstract protected function typeModel(): string;

    /** Container id the caller pinned, if any. */
    abstract protected function typeIdValue(): ?int;

    /** Partition shared by the container type and its rows. */
    protected function typePartition(): string
    {
        return $this->partition();
    }

    /** Whether the container exists in this partition. */
    public function hasType(): bool
    {
        return $this->resolveType() !== null;
    }

    /** Resolve the container inside the same data space as its rows. */
    protected function resolveType(): ?Model
    {
        if ($this->resolvedType !== null) {
            return $this->resolvedType;
        }

        $typeId = $this->typeIdValue();

        return $this->resolvedType = $this->typeModel()::query()
            ->siteContext($this->typePartition())
            ->when($typeId, fn ($query) => $query->whereKey($typeId))
            ->orderBy('id')
            ->first();
    }

    /**
     * Data space and container id of this tree, resolved once and consumed by
     * both the container lookup and the row query.
     *
     * @return array{site: string, partition: string, type_id: int|string|null, team_id: int|string|null}
     */
    protected function scopedType(): array
    {
        $site = $this->siteKey();
        $partition = $this->typePartition();
        $type = $this->resolveType();

        if ($type !== null && (
            (string) $type->getAttribute('site') !== $site
            || (string) $type->getAttribute('partition') !== $partition
        )) {
            throw InvalidScopeException::typeScopeMismatch(
                (string) $type->getKey(),
                (string) $type->getAttribute('site'),
                $site,
            );
        }

        return [
            'site' => $site,
            'partition' => $partition,
            'type_id' => $type?->getKey(),
            'team_id' => current_tenant()?->getKey(),
        ];
    }
}
