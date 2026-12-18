<?php

namespace Wsmallnews\Support\Filament\Concerns;

use Illuminate\Database\Eloquent\Model;
use Wsmallnews\Support\Features\Site\SiteContext;

/**
 * Container type of a panel-managed tree (navigation, category): the container
 * and its rows share the page's site and partition, and the container is created
 * lazily on the first visit.
 *
 * Site, partition and tenant are computed once and reused by the lookup and the
 * write path, so the two can never diverge.
 */
trait HasPanelScopedType
{
    protected ?array $panelScopedAttributes = null;

    /** Container model class of this tree. */
    abstract protected function typeModel(): string;

    /** Name / level / status of a newly created container. */
    abstract protected function typeDefaults(): array;

    /** Site, partition and tenant shared by the container and its rows. */
    protected function panelScopedAttributes(): array
    {
        return $this->panelScopedAttributes ??= [
            'team_id' => current_tenant()?->getKey(),
            'site' => app(SiteContext::class)->requireSite()->key,
            'partition' => static::getPartition(),
        ];
    }

    /** Container of the page's site and partition; created when the page is not in manage mode. */
    protected function resolvePanelType(): ?Model
    {
        $attributes = $this->panelScopedAttributes();

        $type = $this->typeModel()::query()
            ->siteContext($attributes['partition'])
            ->first();

        if ($type !== null || static::getCanManage()) {
            return $type;
        }

        return $this->typeModel()::query()->create([
            ...$attributes,
            ...$this->typeDefaults(),
        ]);
    }
}
