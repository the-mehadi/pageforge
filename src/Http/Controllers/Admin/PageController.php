<?php

namespace Pageforge\PageBuilder\Http\Controllers\Admin;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Routing\Controller;
use Illuminate\Support\Carbon;
use Pageforge\PageBuilder\Enums\PageStatus;
use Pageforge\PageBuilder\Events\PagePublished;
use Pageforge\PageBuilder\Events\PageSaved;
use Pageforge\PageBuilder\Events\PageUnpublished;
use Pageforge\PageBuilder\Http\Requests\PageRequest;
use Pageforge\PageBuilder\Http\Resources\PageResource;
use Pageforge\PageBuilder\Models\Page;

class PageController extends Controller
{
    public function index(): AnonymousResourceCollection
    {
        return PageResource::collection(
            Page::query()->latest('updated_at')->paginate(20)
        );
    }

    public function store(PageRequest $request): JsonResponse
    {
        $validated = $request->validated();

        $page = Page::create([
            'title' => $validated['title'],
            'slug' => filled($validated['slug'] ?? null)
                ? $validated['slug']
                : Page::uniqueSlug($validated['title']),
            'status' => PageStatus::Draft,
            'data' => $validated['data'] ?? null,
            'meta' => $validated['meta'] ?? null,
            'schema_version' => config('pagebuilder.schema_version'),
            'created_by' => $request->user()?->getAuthIdentifier(),
            'updated_by' => $request->user()?->getAuthIdentifier(),
        ]);

        PageSaved::dispatch($page);

        return (new PageResource($page))
            ->response()
            ->setStatusCode(201);
    }

    public function show(Page $page): PageResource
    {
        return new PageResource($page);
    }

    public function update(PageRequest $request, Page $page): PageResource|JsonResponse
    {
        if ($request->filled('expected_updated_at')
            && $page->updated_at !== null
            && $request->input('expected_updated_at') !== $page->updated_at->toIso8601String()) {
            return response()->json([
                'message' => 'This page was changed by someone else. Reload before saving again.',
                'current_updated_at' => $page->updated_at->toIso8601String(),
            ], 409);
        }

        $data = $request->validated();
        unset($data['expected_updated_at']);

        if (array_key_exists('slug', $data) && blank($data['slug'])) {
            unset($data['slug']);
        }

        $originalData = $page->data;
        $data['updated_by'] = $request->user()?->getAuthIdentifier();

        $page->update($data);

        if (array_key_exists('data', $data) && $originalData !== $page->data) {
            $page->revisions()->create([
                'data' => $page->data,
                'schema_version' => $page->schema_version,
                'label' => 'Draft saved',
                'created_by' => $request->user()?->getAuthIdentifier(),
            ]);
        }

        PageSaved::dispatch($page);

        return new PageResource($page->refresh());
    }

    public function destroy(Page $page): Response
    {
        $page->forgetCache();
        $page->delete();

        return response()->noContent();
    }

    public function publish(Request $request, Page $page): PageResource
    {
        $validated = $request->validate([
            'scheduled_at' => ['nullable', 'date'],
        ]);

        $at = filled($validated['scheduled_at'] ?? null)
            ? Carbon::parse($validated['scheduled_at'])
            : null;

        if ($at !== null && $at->isPast()) {
            $at = now();
        }

        $page->publish($at);

        PagePublished::dispatch($page);

        return new PageResource($page->refresh());
    }

    public function unpublish(Page $page): PageResource
    {
        $page->unpublish();

        PageUnpublished::dispatch($page);

        return new PageResource($page->refresh());
    }
}
