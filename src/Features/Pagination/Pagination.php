<?php

namespace Wsmallnews\Support\Features\Pagination;

use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

/**
 * One paged list: the rows to render and what the pagination controls need to know.
 * Built by CanPagination::snPaginate() and rendered with <x-sn-support::pagination>.
 */
final class Pagination
{
    public function __construct(
        public readonly string $pageName,
        public readonly string $pageType,
        public readonly int $page,
        public readonly int $perPage,
        public readonly Collection $items,
        public readonly bool $hasMore,
        public readonly ?LengthAwarePaginator $paginator = null,
    ) {}

    /** No row on the page being rendered. */
    public function isEmpty(): bool
    {
        return $this->items->isEmpty();
    }

    /** Page links of the paginator mode; null in every other mode. */
    public function links(): ?Htmlable
    {
        return $this->paginator?->links();
    }
}
