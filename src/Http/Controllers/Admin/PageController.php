<?php

namespace Pageforge\PageBuilder\Http\Controllers\Admin;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Routing\Controller;
use Pageforge\PageBuilder\Enums\PageStatus;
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

        return (new PageResource($page))
            ->response()
            ->setStatusCode(201);
    }

    public function show(Page $page): PageResource
    {
        return new PageResource($page);
    }

    public function update(PageRequest $request, Page $page): PageResource
    {
        $data = $request->validated();

        if (array_key_exists('slug', $data) && blank($data['slug'])) {
            unset($data['slug']);
        }

        $data['updated_by'] = $request->user()?->getAuthIdentifier();

        $page->update($data);

        return new PageResource($page->refresh());
    }

    public function destroy(Page $page): Response
    {
        $page->delete();

        return response()->noContent();
    }
}
