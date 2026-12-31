# Wsmallnews System Base Support Package

[![Latest Version on Packagist](https://img.shields.io/packagist/v/wsmallnews/support.svg?style=flat-square)](https://packagist.org/packages/wsmallnews/support)
[![GitHub Tests Action Status](https://img.shields.io/github/actions/workflow/status/wsmallnews/support/run-tests.yml?branch=main&label=tests&style=flat-square)](https://github.com/wsmallnews/support/actions?query=workflow%3Arun-tests+branch%3Amain)
[![GitHub Code Style Action Status](https://img.shields.io/github/actions/workflow/status/wsmallnews/support/fix-php-code-style-issues.yml?branch=main&label=code%20style&style=flat-square)](https://github.com/wsmallnews/support/actions?query=workflow%3A"Fix+PHP+code+style+issues"+branch%3Amain)
[![Total Downloads](https://img.shields.io/packagist/dt/wsmallnews/support.svg?style=flat-square)](https://packagist.org/packages/wsmallnews/support)

Base package for the Wsmallnews Filament ecosystem: shared models, component factories, Livewire traits, registries (search, sitemap, feeds, SEO, composition, scheduled tasks, modules), money handling, and the `sn-*` frontend CSS layer.

Every other Wsmallnews package builds on this one. Package-specific conventions for AI agents live in [`resources/boost/guidelines/core.blade.php`](resources/boost/guidelines/core.blade.php).

Repository-only per-feature docs (excluded from release archives): [`docs/README.md`](docs/README.md).

## Requirements

- PHP 8.2+
- Filament 4 or 5 (see `composer.json`)

## Installation

```bash
composer require wsmallnews/support:^1.0
php artisan sn-support:install
```

`sn-support:install` publishes this package's config and migrations, publishes the third-party resources it manages (laravel-settings, laravel-activitylog), then offers to run `migrate`. Add `--no-deps` to publish only this package.

Individual publish tags:

```bash
php artisan vendor:publish --tag="sn-support-config"
php artisan vendor:publish --tag="sn-support-migrations"
php artisan vendor:publish --tag="sn-support-translations"
php artisan vendor:publish --tag="sn-support-views"
```

## Configuration

All keys live in `config/sn/support.php` (read as `config('sn.support.*')`):

| Key | Default | Purpose |
|---|---|---|
| `filesystem_disk` | `null` | Disk for uploads; `null` falls back to Filament's default disk |
| `models.content` | `Models\Content::class` | Swappable model class |
| `models.sms_log` | `Models\SmsLog::class` | Swappable model class |
| `models.scheduled_task` | `Models\ScheduledTask::class` | Swappable model class |
| `models.composition` | `Models\Composition::class` | Swappable model class |
| `models.page` | `Models\Page::class` | Swappable model class |
| `tenant_model` | `null` | Tenant model; `null` disables tenancy |
| `currencies` | `['default' => 'CNY', 'enabled' => ['CNY', 'USD', 'EUR', 'JPY']]` | `enabled` is the installation whitelist (ISO 4217): it validates what sites declare and defines the exchange-rate pairs. `default` is only the fallback for a site that declares no base currency; it must be in `enabled`. See [Money](#money) |
| `exchange.default` | `ecb` | Exchange-rate provider used by the sync command and the scheduler |
| `exchange.providers.<name>.{timeout,retry,frequency}` | see file | Provider settings; `frequency` is a Laravel schedule method, optionally with arguments (`dailyAt:08:00`) |
| `exchange.schedule` | `true` | Register the automatic sync with the scheduler |
| `exchange.stale_hours` | `48` | Rates fetched longer ago are reported as stale |
| `exchange.history_threshold` | `0.001` | Relative change below which no history row is written |
| `action_components.table_record_actions.group` | `true` | Wrap record actions in an `ActionGroup` |
| `action_components.table_record_actions.trigger` | `icon_button` | `icon_button`, `button` or `link` |
| `action_components.table_record_actions.{icon,label,color,size,outlined,tooltip}` | `null` / `false` | Trigger appearance |
| `action_components.table_toolbar_actions.group` | `true` | Wrap bulk actions in a `BulkActionGroup` |
| `action_components.table_toolbar_actions.trigger` | `button` | `button`, `icon_button` or `link` |
| `action_components.table_toolbar_actions.{icon,label,color,size,outlined,tooltip}` | `null` / `false` | Trigger appearance |
| `form_components.editor.max_length` | `null` | Editor character limit |
| `form_components.editor.file_attachment.*` | see file | `visibility`, `max_size` |
| `form_components.editor.markdown.toolbar_buttons` | see file | Markdown toolbar layout |
| `form_components.editor.richtext.{toolbar_buttons,floating_toolbars,text_colors}` | see file | Rich text toolbar layout |
| `form_components.content.types` | `null` | Allowed content types; `null` means all |
| `form_components.content.default_type` | `ContentType::Richtext` | Default content type |
| `theme.*` | `null` | Runtime overrides for `--sn-*` design tokens |
| `search.*` | see [Search](#search) | Global search defaults |
| `sitemap.*` | see [Sitemap](#sitemap) | Sitemap and robots endpoints |
| `feeds.*` | see [Feed](#feed) | RSS endpoints |
| `scheduler.*` | see [Scheduled tasks](#scheduled-tasks) | Task runner settings |

## Features

### Base model layer

- **SupportModel** — base class for every package model, with `BelongsToSite` / `BelongsToPartition` and tenant awareness.
- **Site & partition scopes** — `siteContext()`, `forSite()` and the tenant axis.
- **Content** — polymorphic content storage for `textarea`, `richtext`, `markdown` and `images`; `Features\Content\ContentRenderer` + `ContentSanitizer` render it for display. `<x-sn-support::content :content-type :content>` keeps rich text and Markdown sanitized by default (allow-list via `symfony/html-sanitizer`), escapes plain text and keeps line breaks, and accepts `:sanitize="false"` only for content known to be trusted. `collapse-content` delegates to it and forwards `sanitize`.
- **Composition**, **Page**, **Tag**, **ScheduledTask**, **SmsLog**, **Activity** models.

### Filament component factories

| Factory | Description |
|---|---|
| `FormComponents` | Editor, content type group, enum toggles, order column and money inputs (uploads live in `wsmallnews/media`) |
| `FilterComponents` | Status, morph and date range filters |
| `ActionComponents` | Delete, edit, toggle, switch and error-isolating bulk actions |
| `ColumnComponents` | Content, model, relation, morph and money table columns |

Factories apply `config('sn.support.*')` defaults. When you use a factory, do not set disk, visibility or similar defaults by hand.

### Livewire traits

| Trait | Description |
|---|---|
| `HasContentType` | Changeable content type of the editor (`getContentType()`; null follows the overridable `defaultContentType()`); never describes stored rows |
| `HasAuth` | Auth user management, `authUser()` / `hasAuthUser()` |
| `CanPagination` | `snPaginate()` plus `<x-sn-support::pagination>`: scroll, manual and paginator modes; includes `WithPagination` |
| `CanBeContained` | Whether the component renders its own container |
| `ScopedBySite` | `#[Locked]` `$partition` / `$relatedPartition`; site from `SiteContext` (restored by persistent middleware), partition from the declaration |
| `HasModuleContext` | Config lookup for a component reused by another module |

### Eloquent casts

| Cast | Description |
|---|---|
| `CounterCast` | JSON counters with `0` defaults for missing keys |
| `MoneyCast` | Integer minor units to `Cknow\Money\Money` |
| `ImplodeCast` | Comma separated string to array |

### Other capabilities

- **Enums** — `ContentType`, `CompositionStatus`, `PageStatus`, `ScheduledTaskStatus`, `ActivityLogEvent`.
- **SMS** — `Features\Sms` on top of `overtrue/easy-sms`.
- **Tenant settings** — a database settings repository for `spatie/laravel-settings`.
- **Observers** — activity log observer.
- **Middleware** — `ResolveSiteContext` (site + tenant in one pass) and `ResolveSeo` (aliases `sn-resolve-site-context` / `sn-resolve-seo`).

## Usage

### SupportModel

```php
use Wsmallnews\Support\Models\SupportModel;

class Post extends SupportModel
{
    protected $table = 'posts';
}

Post::query()->forSite('main', 'footer')->get();   // explicit site + partition + context tenant
Post::query()->siteContext()->get();               // current site

$post->site;                         // 'main'
$post->partition;                    // 'main'
$post->getSiteKey();                 // 'main'
$post->getPartition();               // 'main'
```

A partition defaults to `main`; tables that carry no partition column simply have no partition axis. Pass the partition through `forSite()` instead of hand-writing `where('partition', ...)` so the tenant rule stays in the query.

### Component factories

```php
use Wsmallnews\Support\Filament\Forms\FormComponents;

FormComponents::markdownEditor('description');
FormComponents::richEditor('content');
FormComponents::enumsToggleButtons(PostStatus::class, 'status');
FormComponents::orderColumnInput();
FormComponents::contentTypeGroup(types: null, defaultType: ContentType::Richtext);
```

```php
use Wsmallnews\Support\Filament\Filters\FilterComponents;
use Wsmallnews\Support\Filament\Actions\ActionComponents;
use Wsmallnews\Support\Filament\Tables\ColumnComponents;

FilterComponents::statusFilter(PostStatus::class);
FilterComponents::createUpdateRangeFilter();
FilterComponents::dateTimeRangeFilter('published_at', 'Published');

ActionComponents::toggleAction(PostStatus::class, 'status');    // enum with exactly two cases
ActionComponents::switchAction(PostStatus::class, 'status');    // enum with more than two cases
ActionComponents::bulkAction('bulk_publish', fn ($action, $record) => $record->publish());

ColumnComponents::contentColumn('content', 'Content');
ColumnComponents::morphColumn('causer_type', 'Causer', fn ($r) => $r->causer, fn ($r) => $r->causer_type, fn ($r) => $r->causer_id);
```

`bulkAction()` wraps the per-record closure in its own try/catch, counts failures and only reports the first exception. Pass a `prepare` closure for batch preflight work such as eager loading; a throw there fails the whole batch.

### Livewire

```php
use Livewire\WithoutUrlPagination;
use Wsmallnews\Support\Livewire\Base;
use Wsmallnews\Support\Livewire\Concerns\CanPagination;

class CommentList extends Base
{
    use CanPagination;
    use WithoutUrlPagination;   // remove to keep the page in the URL

    public function render()
    {
        $pagination = $this->snPaginate(Comment::query()->where('post_id', $this->postId)->latest()->latest('id'));

        return view('sn-comment::livewire.components.comments', [
            'comments' => $pagination->items,
            'pagination' => $pagination,
        ]);
    }
}
```

The list is the slot of the pagination component:

```blade
<x-sn-support::pagination :pagination="$pagination">
    @foreach ($comments as $comment)
        <livewire:sn-comment::components.comment :comment="$comment" :key="'comment-' . $comment->id" />
    @endforeach
</x-sn-support::pagination>
```

`$pageType` (`scroll`, `manual` or `paginator`) and `$perPage` are public properties, so a host may set them per instance. Scroll and manual modes re-read the first `page × perPage` rows on every render: nothing is merged across requests, so a re-render for any other reason (a row button, a modal) never appends the same rows twice. A different query (filters, sort) starts the list over from page one; its identity is derived from the SQL and bindings, so components write no fingerprint. Eloquent's temporary self-join aliases (`laravel_reserved_N`) are normalized before hashing so a self-relation `withCount` keeps the same identity across requests. Pass `queryId:` only when the bindings change on every request (`now()`).

`paginator` mode uses Laravel's paginator and renders its links. The page name is the query string key (`pageName: 'replies'` gives `?replies=2`) unless the component uses `WithoutUrlPagination`. A URL-bound list adds one browser history entry per page, which is Livewire's own behaviour; a scrolling list usually should not bind the page at all.

Give the query a total order: end it with `->latest('id')` when the sort column can repeat (`->latest()` alone sorts by a second-precision timestamp). Rows with an equal sort key may swap places between two reads, and the next page would then repeat or skip rows.

Named slots: `controls` replaces the default controls (inside the panel, put `x-filament::pagination` in it); `empty` is rendered when the page has no row instead of the default, which is nothing. Put the shared empty state in it:

```blade
<x-sn-support::pagination :pagination="$pagination">
    <ul>@foreach ($comments as $comment) <li wire:key="comment-{{ $comment->id }}">{{ $comment->body }}</li> @endforeach</ul>

    <x-slot:empty>
        <x-sn-support::empty :icon="Heroicon::OutlinedDocumentText" :heading="__('No comments yet')" :contained="false" />
    </x-slot:empty>
</x-sn-support::pagination>
```

Components own their transactions: a frontend page has no panel, so it calls
`DB::transaction()` directly instead of the Filament trait:

```php
DB::transaction(function () use ($flow): void {
    $flow->create();
});
```

### Scope

Every site-scoped model extends `SupportModel`, which uses `BelongsToSite` + `BelongsToPartition`:

```php
Post::query()->siteContext();              // current site (+ site mode tenant rule)
Post::query()->siteContext('footer');      // current site, one partition
Post::query()->forSite('main', 'footer');  // explicit site + partition
Post::query()->forSite(['site' => 'main', 'partition' => 'footer']);
Post::query()->forSite($key, withTenant: false);  // parent already fixes the tenant
```

Filament side:

- `Filament\Concerns\RequiresConfiguration` — base contract for a registered component: partition/module accessors throw a readable exception when the component was never registered.
- `Filament\Concerns\CanBeConfigured` — resolves the partition declared at registration; the site is read from the request's `SiteContext`, never snapshotted at registration.
- `Filament\Resources\Concerns\ScopedQueries` — `applyScopeToQuery()` applies the context site plus the declared partition; tenant filtering stays with Filament's tenancy global scope.
- `Filament\Resources\Concerns\Pages\ForwardsResourceDataSpace` — forwards the resource's partition to its pages and exposes `getDataSpace()` (`['site' => ..., 'partition' => ...]`) for row data.

A missing registration throws `InvalidScopeException` instead of falling back to a `default` partition.

### Configuration mode for resources and pages

```php
use Wsmallnews\Support\Filament\Concerns\CanBeConfigured;

final class PostResource extends BaseResource
{
    use CanBeConfigured;
}
```

Registration is owned by the host plugin: site-aware packages use `RegistersSites`
(`site()->resources()/pages()`), which injects `module_id` and the declared
partition. The site itself is never registered on the component: a panel is a
site, bound per request by `ResolvePanelSiteContext`. There is no separate
config-file registration trait.

One `prefix` may serve a single domain (or a set of non-overlapping domains): a
site without a `domain` matches every host, so registering it alongside a
domained site on the same prefix throws `InvalidSiteException` at boot instead
of silently shadowing one of the two route groups.

`domain` and `prefix` may contain the tenant placeholder `{tenant:slug}` as a
host label, e.g. `{tenant:slug}.example.com`, or as a whole path segment, e.g.
`{tenant:slug}` or `{tenant:slug}/shop`. A placeholder matches one host label /
one path segment and always binds by slug; any other placeholder is rejected.
Nested prefixes are allowed; more segments win over fewer, then more static
characters, and an exact host beats a wildcard on the same prefix. An empty
prefix (or `/`) serves the host root and matches every path at the lowest
priority, so a domain-templated root frontend and a `/shop` frontend can share
a host. The extracted
`tenant` is read before the route's `tenant` parameter, so `sn_route()` keeps
filling the tenant parameter for URL generation.

`module_id` is injected by the registering plugin, so cross-module registration needs no manual declaration.

### Exceptions

Package exceptions extend `SupportException`, so callers can catch the whole family:

```php
use Wsmallnews\Support\Exceptions\SupportException;

class CmsException extends SupportException {}
```

`InvalidScopeException` signals a broken scope configuration.

### Enum helper

```php
use Wsmallnews\Support\Enums\Traits\EnumHelper;

enum PostStatus: string implements HasColor, HasIcon, HasLabel
{
    use EnumHelper;

    case Draft = 'draft';
    case Published = 'published';
}
```

### Casts

```php
use Wsmallnews\Support\Casts\CounterCast;
use Wsmallnews\Support\Casts\ImplodeCast;
use Wsmallnews\Support\Casts\MoneyCast;
use Wsmallnews\Support\Casts\MoneyFieldsCast;

protected $casts = [
    'counter' => CounterCast::class,               // missing keys read as 0
    'tags' => ImplodeCast::class,                  // comma separated string <-> array
    'price' => MoneyCast::class . ':currency',     // integer minor units <-> Money, bound to the row's currency column
    'amount_fields' => MoneyFieldsCast::class . ':currency',   // JSON map of minor units <-> map of Money
];

$post->counter->like_num;                          // 0
$post->incrementJson('counter->like_num');
$product->price;                                  // Money\Money in the row's currency
$product->price = sn_money()->fromDecimal('9.99', 'USD');   // stores 999 and writes currency = USD
$order->amount_fields['shipping'];                // Money in the order currency
```

`MoneyCast` reads strictly (the column must hold integer minor units) and writes `Money` objects or integers; decimal strings and floats are rejected — form input goes through `FormComponents::money()`, which converts it to a `Money` first.

### Rocket

`Rocket` is a three-stage pipeline payload: `params` (read-only input), `radars` (mutable intermediates) and `payloads` (final results).

```php
$rocket = new Rocket;
$rocket->setParams(['user_id' => 1]);
$rocket->setRadar('key', 'value');
$rocket->setPayloads(['result' => $data]);

$rocket->getParam('user_id');
$rocket->getRadar('key');
$rocket->getPayloads();   // Collection
```

Never serialise a whole `Rocket`: radars may hold Eloquent models. Pass scalars such as an id through queues instead.

## Feature registries

All registries key their entries by **module id** (the plugin id, e.g. `sn-cms`). Register in `packageBooted()`.

### Modules

`ModuleRegistry` is the single source of truth for module identity. Register once per package:

```php
use Wsmallnews\Support\Features\Modules\Module;
use Wsmallnews\Support\Features\Modules\ModuleRegistry;

ModuleRegistry::register(new Module(
    id: 'sn-cms',
    namespace: 'Wsmallnews\\Cms',
    plugin: CmsPlugin::class,
));
```

- `moduleOf($class)` resolves the owning module by longest namespace prefix. `HasModuleContext` uses it as the default, so components need no manual owner.
- `require($id)` throws when a module is missing, which catches typos in registries at boot instead of silently dropping registrations.
- `ModuleRegistry::flush()` resets the registry in tests.

### Search

`SearchRegistry` (facade `Search`) collects searchable sources per module and site. A site may host several frontends, so reads name the module explicitly; the registry never derives it from `Site`.

```php
use Wsmallnews\Support\Facades\Search;
use Wsmallnews\Support\Features\Search\SearchSource;

Search::config('sn-cms', [
    'display' => 'page',
    'page' => fn (?string $query) => $site->route('sn-cms', 'search', ['q' => $query]),
], $site)->registers('sn-cms', [
    new SearchSource([
        'key' => 'post',
        'model' => Post::class,
        'group' => 'Posts',
        'query' => fn ($query) => $query->published(),
        'url' => fn ($record) => $site->route('sn-cms', 'posts.show', $record),
    ]),
], $site);

Search::search('sn-cms', $site, 'keyword');  // every source of that module on the site; an unknown module throws
```

Source options:

| Option | Description |
|---|---|
| `key` | Source identifier; defaults to the morph alias or class basename |
| `model` | Model class or morph alias (**required**) |
| `group` | Group label; defaults to the model label |
| `fields` | LIKE columns; defaults to the model's keyword fields minus dotted relation paths |
| `limit` | Results per source |
| `sort` | Source order, ascending |
| `query` | LIKE engine query modifier; receives `($query, Site $site)` |
| `scout` | Scout index modifier; overrides `query` and `fields` |
| `site_scoped` | Isolate rows by the source's site; defaults to `true`. A public model whose table has no scope columns declares `false` — otherwise the first query fails on the missing column |
| `scope_suffix` | Search a declared sub-scope of the site instead of its main scope (e.g. `aaa` for a `PostResource` registered with that suffix). An undeclared suffix throws at registration |
| `title` / `description` / `cover` / `badge` | Display resolvers; default to `HasSnSubject` data |
| `url` | Link resolver; **only** the registrant can provide it, otherwise items are unlinked |
| `view` | Custom item view; falls back to `SearchSource::DEFAULT_ITEM_VIEW` |
| `render` | `fn ($result, $query)` renderer, wins over `view` |
| `visible` | Closure deciding whether the source takes part |
| `results` | Fully custom results, bypassing the engine |

Module options (`Search::config()`) accept **any** key from `sn-support.search` and are stored per site. Resolution order is component property → site declaration → global `sn-support.search` config. There is no module-level fallback: a site that registered no sources simply has none. Re-registering a key overrides the previous source, which lets an app replace a package source.

Every call takes `$module` first, then `$site`; there is no ambient fallback and no module inference. Components get the site from the bound `SiteContext` (`SiteContext::requireSite()`) and the module from their own property (or `app(CmsPlugin::class)->getId()` at the call site).

The registry binds that site to every source on registration, so a source derives its own data space from the `Site` it received instead of reading the ambient request context. `query` modifiers receive the same site as their second argument.

Engines: `database` (default, `WHERE ... LIKE`), `scout` (requires `laravel/scout` and `Searchable` on the model), or a class implementing `Engines\Engine`. Engines implementing `ConfigurableEngine` receive the module options.

Search config keys:

| Key | Default | Purpose |
|---|---|---|
| `engine` | `database` | Fallback engine |
| `display` | `dropdown` | `dropdown` or `page` |
| `page` | `null` | Results page: string gets `?q=` appended, closure builds the URL |
| `limit` | `8` | Results per source |
| `split_terms` | `true` | Split the query on whitespace |
| `terms_operator` | `and` | `and` or `or` for the split terms |
| `show_search_button` | `false` | Render a submit button (page mode only) |
| `case_insensitive` | `true` | Case-insensitive LIKE |
| `debounce` | `300ms` | Frontend input debounce |

Components:

```blade
<livewire:sn-support::components.search placeholder="Search…" :limit="5" />
<livewire:sn-support::components.search-results :limit="10" />
```

`components.search` renders a dropdown or a search field; `components.search-results` renders the result area of a dedicated page and keeps `?q=` in sync.

### Sitemap

`SitemapRegistry` (facade `Sitemap`) aggregates URL sources and robots rules. support exposes `/robots.txt` at the root; `sitemap.xml` belongs to a site and is registered inside that site's route group (`CmsFrontendRoutes` does this for cms).

```php
use Wsmallnews\Support\Facades\Sitemap;

Sitemap::config('sn-cms', ['domain' => 'cms.example.com'], $site)
    ->registers('sn-cms', [
        [
            'key' => 'posts',
            'urls' => fn () => Post::query()->published()->get()->map(fn ($post) => [
                'loc' => $site->route('sn-cms', 'posts.show', $post),
                'lastmod' => $post->updated_at,
            ]),
        ],
    ], $site)
    ->robots('sn-cms', ['disallow' => ['cms/search']]);
```

- `robots.txt` contains the Filament panel paths, the registered disallow rules and one `Sitemap:` line per registered frontend site. Sitemap routes that need a tenant parameter (e.g. `{tenant:slug}`) are skipped by default because the root file cannot know the tenant.
- `Sitemap::robotsUsing(fn (array $lines, $request) => $lines)` replaces the rendered lines (return a string for the full text); use it to advertise per-tenant sitemaps. Without a callback the output is unchanged.
- `Sitemap::render($module, $site)` renders the XML, `Sitemap::getSources($module, $site)` / `getConfig($module, $site)` / `resolveConfig($module, $site, $key)` read it; every read names its module first.
- The rendered sitemap is cached as a whole; call `Sitemap::flush($module, $site)` after content changes.

Config keys: `enabled` (robots endpoint), `robots_uri`, `cache_ttl` (`null` or `0` disables).

### Feed

`FeedRegistry` (facade `Feed`) publishes RSS 2.0 streams. Unlike the sitemap, a site can expose several named streams, so readers subscribe to what they care about.

```php
use Wsmallnews\Support\Facades\Feed;

Feed::config('sn-cms', [], $site)
    ->register('sn-cms', 'posts', [
        'title' => fn () => config('app.name') . ' - Posts',
        'label' => fn () => __('Posts'),
        'description' => fn () => null,
        'link' => fn () => $site->route('sn-cms', 'index'),
        'limit' => 50,
        'items' => fn () => Post::query()->published()->get()->map(fn ($post) => [
            'title' => $post->title,
            'url' => $site->route('sn-cms', 'posts.show', $post),
            'description' => $post->description,
            'updated_at' => $post->published_at,
        ]),
    ], $site);
```

- `items` is required and must be a closure; every entry needs a `url`.
- A site may host several frontends; feed definitions stay isolated per module. A repeated name replaces the previous definition.
- There is no root `/feed`: register the endpoints inside the site route group with `Feed::routes('sn-cms', $site)`, which adds `{prefix}/feed` (module aggregate) and `{prefix}/feed/{name}`. Call it before catch-all segments such as `navigation/{slug}`.
- `Feed::render($module, $site, $name = null)` renders the aggregate stream (or one named feed) programmatically; the aggregate cap follows `resolveConfig`: module declaration (the site's `feed.*` section passed through) > `feeds.aggregate_limit`.
- `Feed::getConfig($module, $site, $key = null, $default = null)` reads site options; `Feed::resolveConfig($module, $site, $key, $default = null)` resolves module declaration > `sn-support.feeds.*` > default.
- `Feed::getFeeds($module, $site)` / `Feed::getFeed($module, $site, $name)` / `Feed::autodiscoveryTags($module, $site)` are the read entries; the last one returns the `<link rel="alternate">` tags for the layout head (`@snFeeds`).
- Every read names its module first: a site may host several frontends, so the registry never guesses which module you meant. `@snFeeds` takes the plugin id from the call site (`@snFeeds(app(CmsPlugin::class)->getId())`).
- Call `Feed::flush()` after content changes.

Config keys (fallbacks; a module passes its site's `feed.*` section through as the declaration): `uri`, `limit`, `aggregate_limit`, `cache_ttl` (`null` or `0` disables). Each module exposes its own streams on the site.

### Seo

Site defaults live in the `SeoRegistry` registry (facade `SeoRegistry`), declared once per site; `Seo` is request-scoped and renders the current page.

```php
use Wsmallnews\Support\Facades\Seo;
use Wsmallnews\Support\Facades\SeoRegistry;

// Site defaults, once per site in the site service
SeoRegistry::config('sn-cms', [
    'site_name' => fn () => config('app.name'),
    'description' => fn () => null,
    'image' => fn () => null,
    'favicon' => fn () => '/favicon.ico',
    'analytics_code' => fn () => null,
], $site);

// Per page, in the routed page
Seo::init('sn-cms')
    ->title($post->title)
    ->description($post->description)
    ->article(['datePublished' => $post->published_at?->toIso8601String()]);
```

Render in the layout: `@snSeo` in `<head>`, `@snSeoAnalytics` before `</body>`, `@snFeeds(app(CmsPlugin::class)->getId())` for autodiscovery links (the site comes from the request, the module from the call site).

- `init()` runs in the `sn-resolve-seo:{module}` route middleware on first render only. Livewire update requests do not re-render the layout, so they need no re-initialisation.
- `article()` assembles an Article JSON-LD node from the page data and switches `og:type` to `article`; `website()` emits the WebSite node; `jsonLd()` appends raw nodes.
- Relative image and canonical URLs are made absolute at render time.

### Composition

`CompositionRegistry` stores the component types a module can compose, plus optional purpose slots (for example a detail-page sidebar).

```php
use Wsmallnews\Support\Facades\CompositionRegistry;

CompositionRegistry::registerPurposes('sn-cms', [
    'post-sidebar' => [
        'label' => fn () => __('Post sidebar'),
        'positions' => ['left', 'right'],
    ],
])->registers('sn-cms', [
    [
        'type' => 'post-detail',
        'label' => fn () => __('Post detail'),
        'component' => \Wsmallnews\Cms\Livewire\PostDetail::class,
        'forms' => fn () => [/* Filament fields */],
        'provides' => fn (array $extras) => ['post' => $extras['post'] ?? null],
    ],
]);
```

- `component` / `components` map one type to one or more Livewire components; `forms` returns the admin form.
- `provides` seeds the row context for later components; `context` declares which keys an item consumes. Context flows left to right inside a row and never crosses rows.
- Rows resolve through `CompositionRenderer::resolveRows()`; `resolveForPurpose()` returns `null` when nothing matches so callers can fall back to their default layout.

### Money

Store money as **integer minor units** in the database, never as floats. Every value in code is a `Money\Money` ([moneyphp/money](https://github.com/moneyphp/money)); `sn_money()` returns the `MoneyManager` that builds, calculates, converts and formats them.

- **Construction**: `fromMinor(1000, 'USD')` (int = minor units), `fromDecimal('10.00', 'USD')` (user input, extra digits rounded half up), `of(Money|int)`. Scalars are never guessed: a decimal string passed to `of()` is an error.
- **Reading**: `minor($money)` (int), `decimal($money)` (`"12.34"`), `defaultCurrency()`, `minorUnit('JPY')` (ISO 4217 digits; unknown codes throw `InvalidCurrencyException`).
- **Arithmetic**: `add()`, `subtract()`, `sum()`, `multiply($money, 3 | '0.85', rounding)` (integer quantity or decimal ratio, rounded once), `allocate($money, [1, 1, 1])` (remainder distribution, the total is preserved), `isNegative()`, `isZero()`, `isPositive()`, `equals()`, `greaterThan()`, `lessThan()`. Mixed currencies throw `SupportException`.
- **Conversion**: `exchangeRate('USD', 'CNY')` returns the rate as a string (the forward pair, else the reciprocal of the reverse pair) and throws `SupportException` when neither direction is known; `convert($money, 'CNY', rounding: 'up', rate: $snapshot)` returns a `Money` in the target currency, `convertMinor()` the minor units. Rounding happens once at the end; pass a snapshotted `rate` to avoid reading the live table.
- **Display**: `format($money)` (symbol + grouped amount), `formatParts($money)` (`['symbol' => '¥', 'amount' => '1,234.56']`), `symbol('USD')`. The currency decides the decimal digits (JPY 0, KWD 3). Formatted strings never go back into the database.
- Currency resolution: **a site's currency wins over the installation fallback**. `sn-support.currencies` is `['default' => 'CNY', 'enabled' => [...]]`: `enabled` is the whitelist that validates what a site declares and defines the exchange-rate pairs; `default` is only used when the panel's site declares no base currency. A site's currencies come as one whole block from its own `options.currencies`, else its module's `options.currencies`: `['default' => 'USD', 'enabled' => ['USD', 'JPY']]`. `enabled` may be omitted and then falls back to the installation whitelist; both must stay inside the whitelist and `default` must be among `enabled`. Without a bound site, `sn_money()->defaultCurrency()` throws `InvalidSiteException` instead of borrowing another currency.
- `CurrencyResolver` also exposes `enabled()`, `isSupported()`, `assertSupported()`, `systemDefault()`, `forSite($site)` and `forSiteKey($siteKey)` (the base currency of the site owning a row's `site` column, for code without a request context); `CurrencyResolver::normalizeSite($block, $source)` validates a block.
- `MoneyCast::class . ':currency'` binds a per-row currency column; a plain `MoneyCast::class`, or an empty bound column, uses the row's own `site` key, and only a row outside every site falls back to the current context. `MoneyFieldsCast` does the same for a JSON map of amounts (`amount_fields`).

```php
$price = sn_money()->fromDecimal('19.99', 'USD');     // Money USD 1999
$tax = sn_money()->multiply($price, '0.1');           // Money USD 200
$total = sn_money()->add($price, $tax);               // Money USD 2199
sn_money()->format($total);                           // $21.99
sn_money()->formatParts(sn_money()->fromMinor(1234, 'JPY'));  // ['¥', '1,234']
sn_money()->convert($total, 'CNY');                   // Money CNY, rounded half up
```

#### Currency-specific prices (`sn_prices`)

Every priced model's own price columns hold **the site default currency** amount, without a currency column. A different price for one currency is a **specific price**: a row in `sn_prices` (`priceable_type`, `priceable_id`, `currency`, `field`, `amount`, unique over the four) that overrides one field of one owner in one currency. Add a price field by naming it; the table does not change. Models use the `HasPrices` trait: variants, extra options, coupon face values, freight. Deleting the owner deletes its rows (polymorphic relations do not cascade; a soft-deleted owner keeps them until it is force-deleted).

```php
$variant->setSpecifics('USD', [                      // one currency, many fields
    'price' => sn_money()->fromDecimal('68', 'USD'),
    'original_price' => sn_money()->fromDecimal('88', 'USD'),
]);
$variant->setSpecific('USD', 'member_price', sn_money()->fromMinor(5000, 'USD'));
$variant->specific('USD', 'price');                  // Money or null (priced by conversion)
$variant->specifics('USD');                          // ["price" => Money, "original_price" => Money]
$variant->forgetSpecific('USD', 'member_price');     // one field back to conversion
$variant->forgetSpecific('USD');                     // every field of the currency
```

The trait knows **no field by name**: `price`, `original_price` or `member_price` are names the pricing package chose, so a caller always passes the field it means and the currency its amount is expressed in. An amount must be in the currency it is filed under, otherwise `SupportException`; `Price` normalises both codes and rejects a field that is not lower snake_case (`/^[a-z][a-z0-9_]{0,39}$/`).

Resolution is per field: a field without a row is converted from its base column (a null base column means the currency has no value either); a specific price without a specific strike-through price keeps the converted strike-through price. An empty input drops the row, so a converted reference price is never stored.

`Pricer::quote($owner, $baseMoney, $currency, $field, $rounding)` quotes **one named amount** in one currency: the owner's specific row wins, otherwise the base amount is used as is or converted through the stored rate (fees round `half_up`, discounts `down`). The returned `FieldQuote` carries `amount`, the `rate` used, and whether it was `converted` / `specific` (`currency()` / `minor()` for convenience). `quoteMany($owner, ['price' => $base, ...], $currency)` quotes several fields sharing one rate lookup and throws when the bases are not in one currency. Pairing fields into a "price + strike-through price" object, fallback chains and order snapshots belong to the caller — support does not assume any field pair exists.

```php
$quote = app(Pricer::class)->quote($variant, $variant->price, 'USD', 'price');
$quote->amount;    // Money USD
$quote->rate;      // "0.14"
$quote->specific;  // true when a sn_prices row supplied it
```

#### Currency pricing registry and panel page

Packages register the models that take specific prices while they boot, and one generic panel page edits them all; nothing about currencies shows up in the package's own forms.

```php
use Wsmallnews\Support\Facades\PriceableRegistry;
use Wsmallnews\Support\Features\Money\Pricing\{Priceable, PriceField, PriceGroup};

PriceableRegistry::register(
    Priceable::make(Product::class)                       // the subject listed on the page
        ->label(fn (Product $product): string => $product->title)
        ->query(fn ($query) => $query->whereHas('variants')->oldest('id'))
        ->editQuery(fn ($query) => $query->with(['extraItems.extra']))
        ->groups([
            PriceGroup::make('variants', 'Variants', [      // rows of a relation
                new PriceField('price', 'Price', column: 'price'),
                new PriceField('original_price', 'Strike-through price', column: 'original_price'),
            ])->rowLabel(fn (Variant $variant): string => $variant->product_spec_text),
            PriceGroup::make('extraItems', 'Extra overrides', [
                new PriceField('price', 'Override', column: 'price_override', base: fn (ExtraItem $item) => $item->price_override ?? $item->extra?->price),
            ]),
            PriceGroup::make(null, 'Cached prices', [        // the subject itself, hidden: conversion only
                new PriceField('price', 'Price', column: 'price'),
            ])->hidden(),
        ]),
);
```

- The list shows one row per subject with the currencies it prices specifically; the edit page picks a currency in the header and shows a table per group (row label, then one money input per field whose grey placeholder is the converted base amount). A group's `schema()` closure replaces its table with a custom layout.
- Every subject gets a resource: extend `Wsmallnews\Support\Filament\Resources\CurrencyPricing\BaseCurrencyPricingResource` (plus `ListCurrencyPricing` / `EditCurrencyPricing` page subclasses that name it) and register it through the package's `ResourceBundle`, so each site has its own.
- `CurrencyPricing::describe()` / `save()` are the services behind the page; `PriceableRegistry::for(Model::class)` returns a subject's definition and throws for a model nobody registered.

#### Changing a site's default currency

Bare amounts mean "site default currency", so changing that currency relabels every one of them. Nothing detects the change: pass the currency the amounts were stored in as `--from`, and the command converts them to the site's current default currency.

```bash
php artisan sn-support:change-base-currency --site=sn-shop:main --from=CNY   # or --all --from=CNY
```

The command converts the **registered base columns** (every `PriceField` that names a `column`) through the stored rate, over every scope and tenant of the site. `sn_prices` (already in their own currency), orders and the rate table are not touched; amounts written in code or in a site's options are not registered and must be reviewed by hand (the command says so). It is never run automatically, and it is **not idempotent** — there is no fingerprint, so run it once per change. A column that stores a site default currency amount must therefore be registered as a price field.

#### Panel currency

A panel is a site: `ResolvePanelSiteContext` binds it for the request. When no `currency` is passed, `FormComponents::money()` and `ColumnComponents::moneyColumn()` read `app(CurrencyResolver::class)->default()` directly; outside a panel request that throws instead of borrowing a global currency. Logic that is not a component — a filter converting its range, a manual comparison — uses the same `app(CurrencyResolver::class)->default()`. Use `CurrencyResolver::forSite($site)` for an explicit site and `forSiteKey($row->site)` for the site a row belongs to.

#### Panel and frontend components

- `FormComponents::money('price', currency: fn ($get) => $get('currency'))` — a text input where the staff types the real amount ("10" is 10 yuan), with the currency symbol as prefix and the currency's decimal digits enforced. The form state is a decimal string; the saved state is a `Money`.
- `ColumnComponents::moneyColumn('price')` — a table column rendering symbol + grouped amount from a `Money` (or integer minor units); pass `currency:` when the row is not in the site default currency.
- `<x-sn-support::amount :amount="$money" />` — the emphasised frontend amount. It only accepts a `Money\Money`; anything else renders a dash, so a bare number can never be shown in the wrong currency.

- Rates live in `sn_exchange_rates` (panel page System › Exchange Rates, one row per ordered pair). `php artisan sn-support:exchange-rate:sync` fetches the configured provider and stores every pair among `currencies.enabled`; the scheduler runs it at the provider's `frequency`. Every new rate value is appended to `sn_exchange_rate_histories`.
- Providers: `ecb` (default) and `open_er_api` are built in; register others with `app(ExchangeRateProviderManager::class)->extend('name', fn (array $config) => new MyProvider($config))` and a matching `exchange.providers.name` block.
- Rows created or edited in the panel are marked manual (`is_manual`) and are left alone by the sync; pass `--force` to overwrite them. `sn_money()->isExchangeRateStale()` reports whether the newest fetch is older than `exchange.stale_hours` — what to do about it is the caller's decision.
- `exchangeRate()` and `convertMinor()` check both currencies against `currencies.enabled` (and ISO 4217) and throw `InvalidCurrencyException` for a misspelled or not enabled code; the same input converts the same way on every site, in the console and in queues. Whether a site offers a currency is the caller's rule: check it with `CurrencyResolver::assertSupported()` before converting.
- Rates are read from `sn_exchange_rates` only; there is no second source to plug in. To set every rate yourself, set `exchange.schedule` to `false` and maintain the pairs on the panel page (or run the sync once and edit what you need).

### Scheduled tasks

`ScheduledTaskRegistry` (facade `ScheduledTask`) maps a morph type to the actions that can be scheduled for it.

```php
use Wsmallnews\Support\Facades\ScheduledTask;

ScheduledTask::registers('sn_post', [
    'publish' => ['label' => __('Publish'), 'handler' => PublishHandler::class],
    'unpublish' => ['label' => __('Unpublish'), 'handler' => UnpublishHandler::class],
]);

// In a form
ScheduledTask::scheduleRepeater('sn_post');
```

Action options: `action`, `label`, `forms` (extra payload fields), `handler` (a closure receiving the task and payload), `visible` (closure receiving the repeater `Get`, used for mutually exclusive states). Actions without `forms` hide the payload fieldset.

The repeater only loads `pending` tasks; executed, cancelled and failed rows stay in the table for auditing.

Run due tasks with:

```bash
php artisan sn-support:run-scheduled-tasks
```

Schedule that command in `routes/console.php` or the console kernel. Config keys: `scheduler.enabled`, `scheduler.frequency` (`everyMinute`, `everyFiveMinutes`, `dailyAt:13:00`, ...), `scheduler.batch_size`, `scheduler.without_overlapping`, `scheduler.overlapping_expire_minutes`.

Filament resources:

- `Filament\Resources\ScheduledTasks\BaseResource` — list and view pages, table and infolist.
- `ScheduledTasks\Widgets\ScheduledTasks` — footer or header widget for a detail page.
- `ScheduledTasks\Concerns\ViewScheduledTasksAction` — row action opening the record's tasks in a slide-over.

### Activity logs and tags

- `Filament\Resources\ActivityLogs\BaseResource` — list, view, export and timeline. `getEloquentQuery()` filters by the default `log_name`. Models may implement `Contracts\HasModelLabel` to customise their label in the type filter.
- `Filament\Resources\Tags\BaseResource` — extend it and override `getTagType()` to scope a tag resource to one tag type.

### Multi-tenancy

Every deployment ships the `teams` table, so `sn-support.tenant_model` is always configured. Whether a request is tenant-scoped is decided by the site mode (frontend) or the panel's tenancy (admin) — never by the config value. `ResolveSiteContext` is registered as a global Livewire persistent middleware (alias `sn-resolve-site-context`): it resolves the site from the matched frontend (or an explicit plugin parameter) and, for Tenant-mode sites, the tenant from the frontend template parameters, falling back to the route's `tenant` parameter, by `slug` (narrowed by the site's `tenantType`).

The package ships a base tenant model (`Wsmallnews\Support\Models\Team`) for the `teams` table (`name`, `avatar_url`, `slug`, `status`, `options`). Extend it in the host app when the tenant needs app-specific relations, then point the config at the subclass:

```php
// config/sn/support.php
'tenant_model' => App\Models\Team::class,

// app/Models/Team.php
class Team extends \Wsmallnews\Support\Models\Team
{
    public function users(): BelongsToMany { ... }
}
```

`Team` implements Filament's `HasAvatar` / `HasName` and casts `status` to `Enums\TeamStatus` (`enabled` / `disabled`). Availability is data only — enforce it in the tenant middleware that fits your panel/frontend stack.

```php
current_tenant();            // panel: Filament tenant; frontend: SiteContext tenant
is_in_panel();
sn_route('page.show');       // adds the tenant parameter when needed
```

`scopeTenant()` follows the current context: a site filters by its mode
(Tenant / Platform / Aggregate), a panel by its tenancy, and code without
either context reads platform rows. Use `forTenant($id)` / `allTenants()` for
explicit console or cross-tenant reads.

Plugin settings use `Tenant\Settings\Repositories\DatabaseSettingsRepository` with the `sn_site_settings` table: rows are scoped per site and per tenant (`team_id IS NULL` = platform rows), with the module kept apart by `group` (`cms_general`, `shop_general`). Support validates at boot that the repository is registered in `config/settings.php`:

```php
'repositories' => [
    'site_database' => [
        'type' => Wsmallnews\Support\Tenant\Settings\Repositories\DatabaseSettingsRepository::class,
        'model' => null,
        'table' => 'sn_site_settings',
        'connection' => null,
    ],
],
```

Additional repositories of your own are unrestricted.

For activity log, point `activity_model` at `Wsmallnews\Support\Models\Activity`. Media uploads and URL helpers live in `wsmallnews/media`.

## Install commands

`PackageInstallCommand` is the base command for extension packages:

```php
use Wsmallnews\Support\Commands\PackageInstallCommand;

class CmsInstallCommand extends PackageInstallCommand
{
    protected string $packageName = 'sn-cms';

    protected function afterPublish(): void
    {
        // package-specific publish steps
    }
}
```

What it does:

1. `InstallPlanner` builds the dependency plan by reading the `wsmallnews/*` requires of the target package and its dependencies from `vendor`, then ordering them topologically. Only packages exposing an `{sn-xxx}:install` command are planned.
2. Dependencies are installed silently (`--as-dependency`): publish only, no prompts.
3. The package publishes its own config and migrations, then runs `afterPublish()`.
4. A single `migrate` prompt runs every pending migration.
5. Only the package being installed is asked to star its repository.

Options: `--no-deps` skips dependency installation; `--as-dependency` is internal and performs no interaction.

## Frontend styles

Include `resources/css/index.css` from your app stylesheet:

- `tokens.css` — design tokens; the only entry point for theming. Geometric tokens flip at `lg`, colour tokens in `.dark`.
- `utilities.css` — shared `sn-*` utilities (containers, badges, buttons, text, empty states, skeletons).
- Frontend buttons use `<x-sn-support::button variant="ghost-primary" size="sm" :icon="...">` (thin wrapper over `.sn-btn`); panel controls keep using `x-filament::button`. Actions that need confirmation, forms or modals remain Filament Actions.
- `content.css` — `sn-prose` typography for rendered content.
- `filament.css` — `sn-filament-*` overrides that depend on Filament internals, available only to packages that inherit support.

Conventions:

- Compose a base class (shape and size) with a modifier class (colour or state), e.g. `sn-badge sn-badge-sm sn-badge-danger`.
- Use `sn-gap`, `sn-margin` and `sn-padded` for block-level spacing instead of fixed `gap-4` / `p-4`.
- `sn-page` is the page skeleton, `sn-content` the content column, `sn-page-x` the horizontal safe padding inside full-width bands.
- `sn-container` is a content card (background, border, shadow), not a generic layout wrapper.
- `sn-hover` / `sn-link` / `sn-active` only style descendants when the outer element is a `sn-container`.
- For dynamic colours use `sn_badge_color()` / `sn_text_color()`, which return `['class' => ..., 'style' => ...]`.

## Utility API

| Method | Purpose |
|---|---|
| `Utils::getConfig($key, $default)` | Read `sn-support` config with dot notation |
| `Utils::getModel($name, $throw = true)` | Resolve a configured model class; `false` allows `null` |
| `Utils::getContentModel()` / `getCompositionModel()` / `getPageModel()` / `getScheduledTaskModel()` / `getSmsLogModel()` | Configured model classes |
| `Utils::getFilesystemDisk()` | Upload disk, falling back to Filament's default |
| `Utils::getTenantModel()` | Configured tenant model |
| `Utils::isTrashed($model)` | Whether the model uses `SoftDeletes` and is currently trashed |
| `Utils::withTrashedRelations(array $relations)` | Eager-load map that includes soft-deleted related models |
| `generate_slug()` | Slug with word-boundary truncation and a random fallback |
| `text_highlight($text, $query)` | Escaped keyword highlighting with `<mark>` |
| `sn_badge_color()` / `sn_text_color()` | Semantic colour to class and style |
| `href_format($url, $newTab, $spaMode)` | `href` / `target` / `wire:navigate` attributes |
| `exception_log($e, $name, $message)` | Structured exception logging |
| `through_cache($key, $callback, $store, $force, $ttl)` | Cache-through reads |
| `tree_to_flatten($tree)` | Flatten a tree collection |
| `remove_query_param_from_url($url, $keys)` | Strip query parameters |

## Testing

```bash
composer test
```

## Changelog

See [CHANGELOG](CHANGELOG.md).

## Contributing

See [CONTRIBUTING](.github/CONTRIBUTING.md).

## Security Vulnerabilities

Please review [our security policy](../../security/policy) on how to report security vulnerabilities.

## Credits

- [smallnews](https://github.com/Wsmallnews)
- [bezhansalleh/filament-plugin-essentials](https://github.com/bezhansalleh/filament-plugin-essentials)
- [filament/filament](https://github.com/filamentphp/filament)
- [overtrue/easy-sms](https://github.com/overtrue/easy-sms)
- [ralphjsmit/livewire-urls](https://github.com/ralphjsmit/livewire-urls)
- [spatie/laravel-activitylog](https://github.com/spatie/laravel-activitylog)
- [spatie/laravel-markdown](https://github.com/spatie/laravel-markdown)
- [spatie/laravel-medialibrary](https://github.com/spatie/laravel-medialibrary)
- [spatie/laravel-settings](https://github.com/spatie/laravel-settings)
- [All Contributors](../../contributors)

## License

The MIT License (MIT). See [License File](LICENSE.md).
