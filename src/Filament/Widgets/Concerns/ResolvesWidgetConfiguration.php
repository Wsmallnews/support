<?php

namespace Wsmallnews\Support\Filament\Widgets\Concerns;

use Livewire\Attributes\Locked;
use Wsmallnews\Support\Features\Site\SiteContext;

/**
 * Host page/resource configuration a panel widget cannot resolve on its own.
 *
 * A widget is not registered through the page/resource configuration system, so
 * its module, partition and related partitions are passed in by the rendering
 * page, mirroring the getters on CanBeConfigured.
 */
trait ResolvesWidgetConfiguration
{
    #[Locked]
    public ?string $moduleId = null;

    #[Locked]
    public ?string $partition = null;

    /** Related resources keyed by relation name; each value is a partition. */
    #[Locked]
    public array $relatedPartition = [];

    public function getModuleId(): ?string
    {
        return $this->moduleId;
    }

    public function getPartition(): string
    {
        return filled($this->partition) ? (string) $this->partition : 'main';
    }

    /** Partition declared for one related key, else this widget's own partition. */
    public function getRelatedPartition(string $related): string
    {
        $partition = $this->relatedPartition[$related] ?? null;

        return filled($partition) ? (string) $partition : $this->getPartition();
    }

    /**
     * Site and partition the widget reads and writes, in the same shape as
     * ForwardsResourceDataSpace::getDataSpace().
     *
     * @return array{site: string, partition: string}
     */
    public function getDataSpace(): array
    {
        return [
            'site' => app(SiteContext::class)->requireSite()->key,
            'partition' => $this->getPartition(),
        ];
    }
}
