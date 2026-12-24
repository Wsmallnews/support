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

    /** Data space of this record: the site key and partition frozen on the row. */
    public function getDataSpace(): array
    {
        return [
            'site' => (string) $this->getSiteKey(),
            'partition' => $this->getPartition(),
        ];
    }

    /** Tenant owning this record (null = platform), read from the row so it holds without a request context. */
    public function getTenantId(): int | string | null
    {
        return $this->getAttribute('team_id');
    }

    /** Default model label. */
    public static function getModelLabel(): string
    {
        return class_basename(static::class);
    }
}
