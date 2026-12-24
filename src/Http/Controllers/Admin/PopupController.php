<?php

namespace Pageforge\PageBuilder\Http\Controllers\Admin;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Routing\Controller;
use Illuminate\Support\Str;
use Pageforge\PageBuilder\Models\Page;
use Pageforge\PageBuilder\Models\Popup;

class PopupController extends Controller
{
    public function index(): JsonResponse
    {
        $popups = Popup::query()
            ->orderByDesc('priority')
            ->orderByDesc('id')
            ->get()
            ->map(fn (Popup $popup) => $this->payload($popup));

        return response()->json(['data' => $popups]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $this->validatePayload($request);

        $base = Str::slug($validated['name']) ?: 'popup';
        $slug = $base;
        $count = 2;

        while (Popup::query()->where('slug', $slug)->exists()) {
            $slug = $base.'-'.$count;
            $count++;
        }

        $popup = Popup::create([
            'name' => $validated['name'],
            'slug' => $slug,
            'data' => $validated['data'] ?? [],
            'conditions' => $validated['conditions'] ?? ['match' => 'all', 'rules' => []],
            'trigger_type' => $validated['trigger_type'] ?? 'page_load',
            'trigger_value' => $validated['trigger_value'] ?? null,
            'priority' => (int) ($validated['priority'] ?? 10),
            'is_active' => $request->has('is_active') ? (bool) $validated['is_active'] : true,
            'schema_version' => config('pagebuilder.schema_version'),
        ]);

        $this->forgetPageCaches();

        return response()->json(['data' => $this->payload($popup)], 201);
    }

    public function show(Popup $popup): JsonResponse
    {
        return response()->json(['data' => $this->payload($popup)]);
    }

    public function update(Request $request, Popup $popup): JsonResponse
    {
        $validated = $this->validatePayload($request);

        $popup->update([
            'name' => $validated['name'],
            'data' => $validated['data'] ?? [],
            'conditions' => $validated['conditions'] ?? ['match' => 'all', 'rules' => []],
            'trigger_type' => $validated['trigger_type'] ?? 'page_load',
            'trigger_value' => $validated['trigger_value'] ?? null,
            'priority' => (int) ($validated['priority'] ?? 10),
            'is_active' => $request->has('is_active') ? (bool) $validated['is_active'] : true,
        ]);

        $this->forgetPageCaches();

        return response()->json(['data' => $this->payload($popup->refresh())]);
    }

    public function destroy(Popup $popup): Response
    {
        $popup->delete();
        $this->forgetPageCaches();

        return response()->noContent();
    }

    private function validatePayload(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'data' => ['nullable', 'array'],
            'conditions' => ['nullable', 'array'],
            'conditions.match' => ['nullable', 'string', 'in:all,any'],
            'conditions.rules' => ['nullable', 'array'],
            'conditions.rules.*.type' => ['nullable', 'string', 'in:all,page,prefix'],
            'conditions.rules.*.value' => ['nullable', 'string', 'max:255'],
            'trigger_type' => ['nullable', 'string', 'in:page_load,delay,scroll,exit_intent,click'],
            'trigger_value' => ['nullable', 'string', 'max:255'],
            'priority' => ['nullable', 'integer', 'min:0', 'max:1000'],
            'is_active' => ['nullable', 'boolean'],
        ]);
    }

    private function payload(Popup $popup): array
    {
        return [
            'id' => $popup->id,
            'name' => $popup->name,
            'slug' => $popup->slug,
            'data' => $popup->data,
            'conditions' => $popup->conditions ?? ['match' => 'all', 'rules' => []],
            'trigger_type' => $popup->trigger_type,
            'trigger_value' => $popup->trigger_value,
            'priority' => $popup->priority,
            'is_active' => $popup->is_active,
            'schema_version' => $popup->schema_version,
            'updated_at' => $popup->updated_at?->toIso8601String(),
        ];
    }

    private function forgetPageCaches(): void
    {
        Page::query()->published()->get()->each->forgetCache();
    }
}
