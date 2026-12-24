<?php

namespace Pageforge\PageBuilder\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PageRevision extends Model
{
    protected $table = 'pb_page_revisions';

    protected $fillable = [
        'page_id',
        'data',
        'schema_version',
        'label',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'data' => 'array',
            'schema_version' => 'integer',
        ];
    }

    public function page(): BelongsTo
    {
        return $this->belongsTo(Page::class);
    }
}
