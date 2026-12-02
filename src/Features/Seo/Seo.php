<?php

namespace Wsmallnews\Support\Features\Seo;

use Illuminate\Support\HtmlString;
use Stringable;
use Wsmallnews\Support\Features\Site\SiteContext;

/**
 * SEO renderer of the current page: the page declarations plus the site defaults of its module.
 * Request-scoped and rebuilt by init(). See the Seo section of the README.
 *
 * @method SeoPage title(?string $title)
 * @method SeoPage description(?string $description)
 * @method SeoPage image(?string $image)
 * @method SeoPage type(string $type)
 * @method SeoPage url(?string $url)
 * @method SeoPage robots(?string $robots)
 * @method SeoPage jsonLd(array $schema)
 * @method SeoPage article(array $extra = [])
 * @method SeoPage website()
 */
class Seo implements Stringable
{
    /** Module the current page belongs to; null falls back to global defaults. */
    protected ?string $forModule = null;

    /**
     * Resolved defaults cache, invalidated by init() when the page or its site changes.
     *
     * @var ?array{site_name: string, description: ?string, image: ?string, favicon: ?string, analytics_code: ?string}
     */
    protected ?array $resolvedDefaults = null;

    /** Cache marker: defaults are per site + module, so switching either invalidates them. */
    protected ?string $resolvedFor = null;

    /** Page-level SEO value object. */
    protected SeoPage $page;

    public function __construct(protected SeoRegistry $registry)
    {
        $this->page = new SeoPage;
    }

    /** Start a page: rebuild the page context and bind its module. Called by the sn-resolve-seo middleware. */
    public function init(?string $module = null): static
    {
        $this->forModule = $module;
        $this->resolvedDefaults = null;
        $this->resolvedFor = null;
        $this->page = new SeoPage;

        return $this;
    }

    /** Module the current page belongs to. */
    public function getFor(): ?string
    {
        return $this->forModule;
    }

    /**
     * Site defaults: what the module declared for the current site, each key with a global fallback.
     *
     * @return array{site_name: string, description: ?string, image: ?string, favicon: ?string, analytics_code: ?string}
     */
    public function defaults(): array
    {
        $site = app(SiteContext::class)->site();
        $marker = ($site?->id() ?? '-') . '|' . ($this->forModule ?? '-');

        if ($this->resolvedDefaults === null || $this->resolvedFor !== $marker) {
            $this->resolvedDefaults = $this->registry->resolve($this->forModule, $site);
            $this->resolvedFor = $marker;
        }

        return $this->resolvedDefaults;
    }

    /** Current page context. */
    public function page(): SeoPage
    {
        return $this->page;
    }

    /**
     * Forward page declarations to SeoPage, so new page methods need no change here.
     *
     * @param  array<int, mixed>  $parameters
     */
    public function __call(string $method, array $parameters): mixed
    {
        if (method_exists($this->page, $method)) {
            return $this->page->{$method}(...$parameters);
        }

        throw new \BadMethodCallException(sprintf('Call to undefined method %s::%s()', static::class, $method));
    }

    /** Render every SEO tag for <head>: page declarations with module defaults as fallback. */
    public function render(): HtmlString
    {
        return $this->page->render($this->defaults());
    }

    /** Render the analytics snippet, for use before </body>. */
    public function renderAnalytics(): HtmlString
    {
        $analytics = $this->defaults()['analytics_code'];

        return new HtmlString(filled($analytics) ? $analytics : '');
    }

    public function __toString(): string
    {
        return $this->render()->toHtml();
    }
}
