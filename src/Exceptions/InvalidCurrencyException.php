<?php

namespace Wsmallnews\Support\Exceptions;

/** A currency that cannot serve: a misshapen configuration, a currency outside the system set, or an unknown code. */
class InvalidCurrencyException extends SupportException
{
    public static function invalidSystemConfig(string $reason): self
    {
        return new self("sn.support.currencies is invalid: {$reason}.");
    }

    public static function unknown(string $currency, string $source): self
    {
        return new self("Currency [{$currency}] is not in the installation whitelist sn.support.currencies ({$source}).");
    }

    public static function defaultNotEnabled(string $default, string $source): self
    {
        return new self("Default currency [{$default}] must be listed in the enabled currencies ({$source}).");
    }

    public static function malformed(string $source): self
    {
        return new self("Currency configuration must be an array with a string `default` and a non-empty list `enabled` ({$source}).");
    }

    /** A site that owns money did not declare its base currency; there is no global fallback. */
    public static function missingSiteDefault(string $siteId): self
    {
        return new self("Site [{$siteId}] declares no base currency: set its `currencies.default` option (or its module's `options.currencies.default`).");
    }

    public static function notIso(string $currency): self
    {
        return new self("Currency [{$currency}] is not an ISO 4217 currency, so its minor unit is unknown.");
    }
}
