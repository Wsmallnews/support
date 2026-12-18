<?php

namespace Wsmallnews\Support\Models\Concerns;

use Illuminate\Database\Eloquent\Builder;
use InvalidArgumentException;

/**
 * Partition axis of a record: which slice of a site the row belongs to
 * ("cms-posts", "catalog", "footer", ...).
 *
 * A partition is scoped by the site column, never by a composed string: the two
 * axes stay independent so one can never be read as the other.
 */
trait BelongsToPartition
{
    /** Partition of this record; tables without a partition column fall back to "main". */
    public function getPartition(): string
    {
        return (string) ($this->partition ?? 'main');
    }

    /** Narrow a query to one partition; a relation may also narrow to the model's own. */
    public function scopePartition(Builder $query, string $partition): Builder
    {
        if (trim($partition) === '') {
            throw new InvalidArgumentException(
                'A partition scope needs a non-empty partition name; omit the scope instead of passing an empty string.'
            );
        }

        return $query->where('partition', $partition);
    }
}
