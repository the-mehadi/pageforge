<?php

namespace Pageforge\PageBuilder\Models;

use Illuminate\Database\Eloquent\Model;

class ThemeTemplate extends Model
{
    protected $table = 'pb_theme_templates';

    protected $fillable = [
        'name',
        'type',
        'data',
        'conditions',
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
