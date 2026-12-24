<?php

namespace Pageforge\PageBuilder\Models;

use Illuminate\Database\Eloquent\Model;

class Setting extends Model
{
    protected $table = 'pb_settings';

    protected $fillable = [
        'key',
        'value',
    ];

    protected function casts(): array
    {
        return [
            'value' => 'array',
        ];
    }

    public static function getValue(string $key, array $default = []): array
    {
        $setting = static::query()->where('key', $key)->first();

        return is_array($setting?->value) ? $setting->value : $default;
    }

    public static function setValue(string $key, array $value): void
    {
        static::query()->updateOrCreate(['key' => $key], ['value' => $value]);
    }
}
