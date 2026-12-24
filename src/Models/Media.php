<?php

namespace Pageforge\PageBuilder\Models;

use Illuminate\Database\Eloquent\Model;

class Media extends Model
{
    protected $table = 'pb_media';

    protected $fillable = [
        'disk',
        'path',
        'filename',
        'mime_type',
        'size',
        'width',
        'height',
        'alt',
        'uploaded_by',
    ];

    protected function casts(): array
    {
        return [
            'size' => 'integer',
            'width' => 'integer',
            'height' => 'integer',
            'uploaded_by' => 'integer',
        ];
    }
}
