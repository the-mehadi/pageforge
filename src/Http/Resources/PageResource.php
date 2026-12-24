<?php

namespace Pageforge\PageBuilder\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Route;

class PageResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'slug' => $this->slug,
            'status' => $this->status->value,
            'puck' => $this->data,
            'meta' => $this->meta,
            'schema_version' => $this->schema_version,
            'published_at' => $this->published_at?->toIso8601String(),
            'public_url' => $this->isPublished() && Route::has('pagebuilder.public.show')
                ? route('pagebuilder.public.show', $this->slug)
                : null,
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
