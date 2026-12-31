<?php

namespace Wsmallnews\Support\Features\Site;

/** A matched frontend plus the parameters extracted from its host/path template. */
final class FrontendMatch
{
    /**
     * @param  array<string, string>  $parameters
     */
    public function __construct(
        public readonly Frontend $frontend,
        public readonly array $parameters = [],
    ) {}

    public function parameter(string $name, mixed $default = null): mixed
    {
        return $this->parameters[$name] ?? $default;
    }
}
