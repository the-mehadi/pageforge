<?php

namespace Pageforge\PageBuilder\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Pageforge\PageBuilder\Enums\PageStatus;

class Page extends Model
{
    protected $table = 'pb_pages';

    protected $fillable = [
        'title',
        'slug',
        'status',
        'data',
        'published_data',
        'published_meta',
        'schema_version',
        'meta',
        'published_at',
        'created_by',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'data' => 'array',
            'published_data' => 'array',
            'published_meta' => 'array',
            'meta' => 'array',
            'status' => PageStatus::class,
            'schema_version' => 'integer',
            'published_at' => 'datetime',
        ];
    }

    public function revisions(): HasMany
    {
        return $this->revisionsRelation();
    }

    protected function revisionsRelation(): HasMany
    {
        return $this->hasMany(PageRevision::class);
    }

    public function scopePublished($query)
    {
        return $query->where('status', PageStatus::Published)
            ->whereNotNull('published_at')
            ->where('published_at', '<=', now());
    }

    public function isPublished(): bool
    {
        return $this->status === PageStatus::Published
            && $this->published_at !== null
            && $this->published_at->lte(now());
    }

    public function isScheduled(): bool
    {
        return $this->status === PageStatus::Published
            && $this->published_at !== null
            && $this->published_at->isFuture();
    }

    public function publish(?Carbon $at = null): void
    {
        $this->published_data = $this->data;
        $this->published_meta = $this->meta;
        $this->status = PageStatus::Published;
        $this->published_at = $at ?? now();
        $this->save();

        $this->forgetCache();
    }

    public function unpublish(): void
    {
        $this->status = PageStatus::Draft;
        $this->published_at = null;
        $this->published_data = null;
        $this->published_meta = null;
        $this->save();

        $this->forgetCache();
    }

    public function publishedMeta(): array
    {
        return is_array($this->published_meta) ? $this->published_meta : [];
    }

    public function publishedData(): array
    {
        return is_array($this->published_data) ? $this->published_data : [];
    }

    public function cacheKey(): string
    {
        $prefix = config('pagebuilder.cache.prefix', 'pagebuilder');
        $fingerprint = substr(md5(json_encode($this->published_data) ?: ''), 0, 12);

        return $prefix.':page:'.$this->id.':'.($this->published_at?->timestamp ?? 0).':'.$fingerprint;
    }

    public function forgetCache(): void
    {
        Cache::store(config('pagebuilder.cache.store'))->forget($this->cacheKey());
    }

    public static function uniqueSlug(string $title, ?int $ignoreId = null): string
    {
        $base = Str::slug($title) ?: 'page';
        $slug = $base;
        $count = 2;

        while (static::query()
            ->where('slug', $slug)
            ->when($ignoreId, fn ($query) => $query->whereKeyNot($ignoreId))
            ->exists()) {
            $slug = "{$base}-{$count}";
            $count++;
        }

        return $slug;
    }
}
