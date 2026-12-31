<?php

namespace Wsmallnews\Support\Features\Site;

use Wsmallnews\Support\Exceptions\InvalidSiteException;

/**
 * Registry of frontend entries, rebuilt from panels at boot.
 *
 * Lookup is "host + path prefix": the host must match the entry's host
 * template (or the entry accepts every host) and the prefix template must match
 * a whole leading segment run. The most specific prefix wins, so nested
 * prefixes never shadow each other by registration order.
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
        return $this->matchRequest($host, $path)?->frontend;
    }

    /**
     * Resolve the frontend a request belongs to, with template parameters.
     *
     * @param  string  $host  Request host without scheme
     * @param  string  $path  Request path without a leading slash
     */
    public function matchRequest(string $host, string $path): ?FrontendMatch
    {
        $host = strtolower(trim($host));
        $path = trim($path, '/');

        $matched = null;
        $matchedWeight = -1;
        $matchedHostRank = -1;
        $matchedParameters = [];

        foreach ($this->frontends as $frontend) {
            if (! $frontend->routable) {
                continue;
            }

            $hostParameters = $frontend->matchHost($host);
            if ($hostParameters === null) {
                continue;
            }

            $pathParameters = $frontend->matchPath($path);
            if ($pathParameters === null) {
                continue;
            }

            $weight = $frontend->pathWeight();
            $hostRank = $frontend->hostRank();

            // A more specific prefix wins; an exact host beats a wildcard on the same prefix.
            if ($weight > $matchedWeight || ($weight === $matchedWeight && $hostRank > $matchedHostRank)) {
                $matched = $frontend;
                $matchedWeight = $weight;
                $matchedHostRank = $hostRank;
                $matchedParameters = array_merge($hostParameters, $pathParameters);
            }
        }

        return $matched === null ? null : new FrontendMatch($matched, $matchedParameters);
    }

    public function flush(): void
    {
        $this->frontends = [];
        $this->addresses = [];
        $this->prefixes = [];
    }
}
