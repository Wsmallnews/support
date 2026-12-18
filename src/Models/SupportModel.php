<?php

namespace Wsmallnews\Support\Models;

use Illuminate\Database\Eloquent\Model;
use Wsmallnews\Support\Contracts\HasModelLabel;
use Wsmallnews\Support\Models\Concerns\BelongsToPartition;
use Wsmallnews\Support\Models\Concerns\BelongsToSite;

/**
 * Base model of the support package: every business model lives in a site and
 * a partition, and may additionally belong to a tenant.
 */
class SupportModel extends Model implements HasModelLabel
{
    use BelongsToPartition;
    use BelongsToSite;

    /** Default model label. */
    public static function getModelLabel(): string
    {
        return class_basename(static::class);
    }
}
