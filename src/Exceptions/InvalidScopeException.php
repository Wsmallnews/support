<?php

namespace Wsmallnews\Support\Exceptions;

use Exception;

/** Raised when a component, site or partition cannot be resolved consistently. */
class InvalidScopeException extends Exception
{
    /** An explicit-site query was called without a data space. */
    public static function missingDataSpace(string $reason): self
    {
        return new self("Missing data space: {$reason}.");
    }

    /** A component's declared partition and its explicit instance partition disagree. */
    public static function partitionConflict(string $class, string $declared, string $given): self
    {
        return new self(
            "Component [{$class}] declares partition [{$declared}], but was given [{$given}]. "
            . 'The declared partition is part of the component identity and cannot be overridden; '
            . 'use a component without a declared partition for another one.'
        );
    }

    /** A container type and its rows resolved to different data spaces. */
    public static function typeScopeMismatch(string $typeId, string $typeScope, string $requestedScope): self
    {
        return new self(
            "Type [{$typeId}] belongs to [{$typeScope}], but the component resolved [{$requestedScope}]. "
            . 'A container type and its rows must share one site and partition.'
        );
    }

    /** No registered component on this site declares the requested partition. */
    public static function unknownPartition(string $siteId, string $partition, array $available): self
    {
        $known = $available === [] ? 'none' : implode(', ', $available);

        return new self(
            "Site [{$siteId}] has no partition [{$partition}]. Declared partitions: {$known}. "
            . 'Declare it on the component class via getDefaultPartition() or a partition override.'
        );
    }

    /** A registration-derived value (module id, partition, ...) was requested on an unconfigured component. */
    public static function missingComponentConfiguration(string $class, string $what): self
    {
        return new self(
            "Component [{$class}] cannot resolve its {$what}: it was not registered with a configuration. "
            . 'Register it through the host plugin, or use CanBeConfigured on a consumer-built component.'
        );
    }
}
