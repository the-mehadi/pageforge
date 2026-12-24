<?php

namespace Pageforge\PageBuilder\Http\Controllers\Admin;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Routing\Controller;
use Pageforge\PageBuilder\Models\Page;
use Pageforge\PageBuilder\Models\ThemeTemplate;

class ThemeController extends Controller
{
    public function index(): JsonResponse
    {
        $templates = ThemeTemplate::query()
            ->orderByDesc('priority')
            ->orderByDesc('id')
            ->get()
            ->map(fn (ThemeTemplate $template) => $this->payload($template));

        return response()->json(['data' => $templates]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $this->validatePayload($request);

        $template = ThemeTemplate::create([
            'name' => $validated['name'],
            'type' => $validated['type'],
            'data' => $validated['data'] ?? [],
            'conditions' => $validated['conditions'] ?? ['match' => 'all', 'rules' => []],
            'priority' => (int) ($validated['priority'] ?? 10),
            'is_active' => $request->has('is_active') ? (bool) $validated['is_active'] : true,
            'schema_version' => config('pagebuilder.schema_version'),
        ]);

        $this->forgetPageCaches();

        return response()->json(['data' => $this->payload($template)], 201);
    }

    public function show(ThemeTemplate $themeTemplate): JsonResponse
    {
        return response()->json(['data' => $this->payload($themeTemplate)]);
    }

    public function update(Request $request, ThemeTemplate $themeTemplate): JsonResponse
    {
        $validated = $this->validatePayload($request);

        $themeTemplate->update([
            'name' => $validated['name'],
            'type' => $validated['type'],
            'data' => $validated['data'] ?? [],
            'conditions' => $validated['conditions'] ?? ['match' => 'all', 'rules' => []],
            'priority' => (int) ($validated['priority'] ?? 10),
            'is_active' => $request->has('is_active') ? (bool) $validated['is_active'] : true,
        ]);

        $this->forgetPageCaches();

        return response()->json(['data' => $this->payload($themeTemplate->refresh())]);
    }

    public function destroy(ThemeTemplate $themeTemplate): Response
    {
        $themeTemplate->delete();
        $this->forgetPageCaches();

        return response()->noContent();
    }

    private function validatePayload(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'type' => ['required', 'string', 'in:header,footer,single,archive,not_found'],
            'data' => ['nullable', 'array'],
            'conditions' => ['nullable', 'array'],
            'conditions.match' => ['nullable', 'string', 'in:all,any'],
            'conditions.rules' => ['nullable', 'array'],
            'conditions.rules.*.type' => ['nullable', 'string', 'in:all,page,prefix'],
            'conditions.rules.*.value' => ['nullable', 'string', 'max:255'],
            'priority' => ['nullable', 'integer', 'min:0', 'max:1000'],
            'is_active' => ['nullable', 'boolean'],
        ]);
    }

    private function payload(ThemeTemplate $template): array
    {
        return [
            'id' => $template->id,
            'name' => $template->name,
            'type' => $template->type,
            'data' => $template->data,
            'conditions' => $template->conditions ?? ['match' => 'all', 'rules' => []],
            'priority' => $template->priority,
            'is_active' => $template->is_active,
            'schema_version' => $template->schema_version,
            'updated_at' => $template->updated_at?->toIso8601String(),
        ];
    }

    private function forgetPageCaches(): void
    {
        Page::query()->published()->get()->each->forgetCache();
    }
}
