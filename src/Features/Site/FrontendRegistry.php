<?php

namespace Wsmallnews\Support\Features\Site;

use Wsmallnews\Support\Exceptions\InvalidSiteException;

/**
 * Registry of frontend entries, rebuilt from panels at boot.
 *
 * Lookup is "host + path prefix": the request host must equal the entry's host
 * (or the entry accepts every host) and the entry's prefix must be a whole
 * leading segment of the request path. The longest prefix wins, so `/shop` and
 * `/shop/vip` never shadow each other by registration order.
 */
final class FrontendRegistry
{
    /** @var array<string, Frontend> uid => frontend */
    private array $frontends = [];

    /** @var array<string, string> address => uid */
    private array $addresses = [];

    /** @var array<string, list<array{host: ?string, uid: string}>> prefix => registrations */
    private array $prefixes = [];

    public function register(Frontend $frontend): void
    {
        $uid = $frontend->uid();

        if (isset($this->frontends[$uid])) {
            throw InvalidSiteException::duplicateFrontend($uid, $frontend->siteKey);
        }

        $claimed = null;

        if ($frontend->routable) {
            $address = $frontend->address();
            $claimed = $this->addresses[$address] ?? null;

            if ($claimed !== null) {
                throw InvalidSiteException::duplicateFrontendAddress($uid, $claimed, $address);
            }

            // A wildcard host matches every domain, so it would shadow — or be
            // shadowed by, in registration order — any domained entry sharing
            // its prefix. Exact duplicates are caught above; this guards the overlap.
            foreach ($this->prefixes[$frontend->path()] ?? [] as $registration) {
                if (
                    $frontend->host() === null
                    || $registration['host'] === null
                    || $frontend->host() === $registration['host']
                ) {
                    throw InvalidSiteException::overlappingAddress($uid, $registration['uid'], $frontend->path());
                }
            }
        }

        $this->frontends[$uid] = $frontend;

        if ($frontend->routable) {
            $this->addresses[$frontend->address()] = $uid;
            $this->prefixes[$frontend->path()][] = ['host' => $frontend->host(), 'uid' => $uid];
        }
    }

    /** @return array<string, Frontend> */
    public function all(): array
    {
        return $this->frontends;
    }

    /** @return array<string, Frontend> */
    public function forSite(string $siteKey): array
    {
        return array_filter(
            $this->frontends,
            static fn (Frontend $frontend): bool => $frontend->siteKey === $siteKey,
        );
    }

    /**
     * Every frontend of one plugin: at most one per site, several across sites.
     *
     * @return array<string, Frontend>
     */
    public function forPlugin(string $pluginId): array
    {
        return array_filter(
            $this->frontends,
            static fn (Frontend $frontend): bool => $frontend->pluginId === $pluginId,
        );
    }

    public function get(string $siteKey, string $pluginId): ?Frontend
    {
        return $this->frontends["{$siteKey}|{$pluginId}"] ?? null;
    }

    /**
     * Resolve the frontend a request belongs to.
     *
     * @param  string  $host  Request host without scheme, lower-cased
     * @param  string  $path  Request path without a leading slash
     */
    public function match(string $host, string $path): ?Frontend
    {
        $host = strtolower(trim($host));
        $path = trim($path, '/');

        $matched = null;
        $matchedLength = -1;

        foreach ($this->frontends as $frontend) {
            if (! $frontend->routable) {
                continue;
            }

            $frontendHost = $frontend->host();

            if ($frontendHost !== null && $frontendHost !== $host) {
                continue;
            }

            $prefix = $frontend->path();

            if ($prefix !== '' && $path !== $prefix && ! str_starts_with($path, "{$prefix}/")) {
                continue;
            }

            $length = strlen($prefix);

            // An exact host beats a wildcard on the same prefix.
            if ($length > $matchedLength || ($length === $matchedLength && $matched?->host() === null && $frontendHost !== null)) {
                $matched = $frontend;
                $matchedLength = $length;
            }
        }

        return $matched;
    }

    public function flush(): void
    {
        $this->frontends = [];
        $this->addresses = [];
        $this->prefixes = [];
    }
}
