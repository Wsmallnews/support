<?php

namespace Wsmallnews\Support\Livewire;

use Livewire\Component;
use Wsmallnews\Support\Contracts\HasSnIdentifiable;
use Wsmallnews\Support\Features\Site\SiteContext;
use Wsmallnews\Support\Livewire\Concerns\ScopedBySite;

/**
 * Site-bound base of every frontend component.
 *
 * There is no transaction helper here on purpose: a component that needs one
 * wraps the work in DB::transaction() itself, the same call a console command or
 * a job makes. Filament's CanUseDatabaseTransactions would tie the switch to the
 * current panel, which a frontend page does not have.
 */
class Base extends Component
{
    use ScopedBySite;

    /**
     * Current authenticated identity of the bound site (member or user, decided
     * by the site's auth.user_type). Read-only: components that accept an
     * explicit `authUser` prop use HasAuth, which overrides this as a fallback.
     */
    public function getAuthUser(): ?HasSnIdentifiable
    {
        $user = app(SiteContext::class)->getAuthUser();

        return $user instanceof HasSnIdentifiable ? $user : null;
    }
}
