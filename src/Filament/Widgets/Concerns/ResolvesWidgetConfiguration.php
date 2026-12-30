<?php

namespace Wsmallnews\Support\Filament\Widgets\Concerns;

use Livewire\Attributes\Locked;
use Wsmallnews\Support\Features\Site\SiteContext;

/**
 * Data context a panel widget cannot infer from the host page or resource.
 *
 * The rendering page/resource passes site, module and partition explicitly,
 * mirroring the getters on CanBeConfigured. Permission scope is not derived
 * from these values: a widget's permission nodes always belong to the widget's
 * own module and the main partition.
 */
trait ResolvesWidgetConfiguration
{
    #[Locked]
    public ?string $site = null;

    #[Locked]
    public ?string $moduleId = null;

    #[Locked]
    public ?string $partition = null;

    /** Related resources keyed by relation name; each value is a partition. */
    #[Locked]
    public array $relatedPartition = [];

    public function getSite(): string
    {
        return filled($this->site) ? (string) $this->site : app(SiteContext::class)->requireSite()->key;
    }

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
            'site' => $this->getSite(),
            'partition' => $this->getPartition(),
        ];
    }
}
