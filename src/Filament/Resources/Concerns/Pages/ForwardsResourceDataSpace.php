<?php

namespace Wsmallnews\Support\Filament\Resources\Concerns\Pages;

use Wsmallnews\Support\Features\Site\SiteContext;

/**
 * Forwards the partition declared on the resource to its pages (create / edit /
 * list). The site is request context, not a resource declaration, so pages read
 * it from SiteContext like every other panel component.
 */
trait ForwardsResourceDataSpace
{
    /** Module id declared on the owning resource. */
    public static function getModuleId(): ?string
    {
        return static::getResource()::getModuleId();
    }

    public static function getPartition(): string
    {
        return static::getResource()::getPartition();
    }

    public static function getRelatedPartition(string $related): string
    {
        return static::getResource()::getRelatedPartition($related);
    }

    /**
     * Site and partition the page writes, ready to merge into row data.
     *
     * @return array{site: string, partition: string}
     */
    public static function getDataSpace(): array
    {
        return [
            'site' => app(SiteContext::class)->requireSite()->key,
            'partition' => static::getPartition(),
        ];
    }
}
