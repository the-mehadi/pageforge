<?php

namespace Pageforge\PageBuilder\Models;

use Illuminate\Database\Eloquent\Model;

class Template extends Model
{
    protected $table = 'pb_templates';

    protected $fillable = [
        'name',
        'slug',
        'data',
        'schema_version',
    ];

    protected function casts(): array
    {
        return [
            'data' => 'array',
            'schema_version' => 'integer',
        ];
    }
}
