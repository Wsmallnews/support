<?php

namespace Wsmallnews\Support\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Wsmallnews\Support\Enums\ContentType;
use Wsmallnews\Support\Support\Utils;

class Content extends SupportModel
{
    protected $table = 'sn_contents';

    protected $casts = [
        'content_type' => ContentType::class,
    ];

    /** Fill the tenant from the current context when the row does not carry one. */
    protected static function booted(): void
    {
        static::creating(function ($model): void {
            if (! isset($model->team_id)) {
                $model->team_id = current_tenant()?->getKey();
            }
        });
    }

    public function contentable(): MorphTo
    {
        return $this->morphTo();
    }

    public function team(): BelongsTo
    {
        return $this->belongsTo(Utils::getTenantModel());
    }
}
