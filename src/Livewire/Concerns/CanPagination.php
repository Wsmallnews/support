<?php

namespace Wsmallnews\Support\Livewire\Concerns;

use Illuminate\Contracts\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Livewire\Attributes\Locked;
use Livewire\WithPagination;
use Wsmallnews\Support\Features\Pagination\Pagination;

trait CanPagination
{
    use WithPagination;

    /** Pagination mode: scroll, manual or paginator. */
    public string $pageType = 'scroll';

    /** Page parameter name; also the query string key when the page is bound to the URL. */
    public string $pageName = 'page';

    /** Items per page. */
    public int $perPage = 10;

    /** Identity of the query behind each page name; a different query is a different list. */
    #[Locked]
    public array $paginationQueryIds = [];

    /** Highest page a scroll or manual list loads; the page of a URL-bound list is client input. */
    protected int $maxPaginationPages = 100;

    /**
     * Page a query: the rows to render plus what <x-sn-support::pagination> draws.
     *
     * @param  string|null  $queryId  Fixes the identity of a query whose bindings change on every
     *                                request (now()); null derives it from the SQL and bindings
     */
    public function snPaginate(Builder $builder, ?string $pageName = null, ?string $pageType = null, ?int $perPage = null, ?string $queryId = null): Pagination
    {
        $pageName ??= $this->pageName;
        $pageType ??= $this->pageType;
        $perPage = max(1, $perPage ?? $this->perPage);

        $queryId ??= $this->paginationQueryId($builder);

        // Only a recorded identity that changed starts the list over: the first render must keep
        // the page the URL carries.
        $knownId = $this->paginationQueryIds[$pageName] ?? null;

        if ($knownId !== null && $knownId !== $queryId) {
            $this->resetPage($pageName);
        }

        $this->paginationQueryIds[$pageName] = $queryId;

        if ($pageType === 'paginator') {
            /** @var LengthAwarePaginator $paginator */
            $paginator = $builder->paginate($perPage, pageName: $pageName);

            return new Pagination($pageName, $pageType, $paginator->currentPage(), $perPage, $paginator->getCollection(), $paginator->hasMorePages(), $paginator);
        }

        // Every render re-reads the first page × perPage rows. Nothing is carried over between
        // requests, so a re-render for any other reason can never append the same rows twice.
        $page = min(max((int) $this->getPage($pageName), 1), $this->maxPaginationPages);
        $limit = $page * $perPage;
        $rows = $builder->limit($limit + 1)->get();

        return new Pagination($pageName, $pageType, $page, $perPage, $rows->take($limit)->values(), $rows->count() > $limit && $page < $this->maxPaginationPages);
    }

    /**
     * Identity of a query derived from its SQL and bindings. Eloquent numbers the temporary
     * aliases of self-join subqueries (`laravel_reserved_0`, `laravel_reserved_1`, ...) per
     * process, so they are normalized away: the same query must keep the same identity across
     * requests and not reset the page.
     */
    protected function paginationQueryId(Builder $builder): string
    {
        $sql = preg_replace('/laravel_reserved_\d+/', 'laravel_reserved', $builder->toSql());

        return md5($sql . serialize($builder->getConnection()->prepareBindings($builder->getBindings())));
    }
}
