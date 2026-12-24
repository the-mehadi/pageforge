<?php

namespace Pageforge\PageBuilder\Http\Controllers\Admin;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Pageforge\PageBuilder\Events\PageSaved;
use Pageforge\PageBuilder\Http\Resources\PageResource;
use Pageforge\PageBuilder\Models\Page;
use Pageforge\PageBuilder\Models\PageRevision;

class RevisionController extends Controller
{
    public function index(Page $page): JsonResponse
    {
        $revisions = $page->revisions()
            ->latest('id')
            ->limit(50)
            ->get()
            ->map(fn (PageRevision $revision) => [
                'id' => $revision->id,
                'label' => $revision->label,
                'created_at' => $revision->created_at?->toIso8601String(),
            ])
            ->values();

        return response()->json(['data' => $revisions]);
    }

    public function restore(Request $request, Page $page, PageRevision $revision): PageResource
    {
        if ($revision->page_id !== $page->id) {
            abort(404);
        }

        $page->update([
            'data' => $revision->data,
            'updated_by' => $request->user()?->getAuthIdentifier(),
        ]);

        PageSaved::dispatch($page);

        return new PageResource($page->refresh());
    }
}
