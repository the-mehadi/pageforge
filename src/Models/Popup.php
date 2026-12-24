<?php

namespace Pageforge\PageBuilder\Models;

use Illuminate\Database\Eloquent\Model;

class Popup extends Model
{
    protected $table = 'pb_popups';

    protected $fillable = [
        'name',
        'slug',
        'data',
        'conditions',
        'trigger_type',
        'trigger_value',
        'priority',
        'is_active',
        'schema_version',
    ];

    protected function casts(): array
    {
        return [
            'data' => 'array',
            'conditions' => 'array',
            'priority' => 'integer',
            'is_active' => 'boolean',
            'schema_version' => 'integer',
        ];
    }
}
