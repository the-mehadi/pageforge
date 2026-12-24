<?php

namespace Pageforge\PageBuilder\Http\Controllers\Admin;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Routing\Controller;
use Illuminate\Support\Str;
use Pageforge\PageBuilder\Models\Template;

class TemplateController extends Controller
{
    public function index(): JsonResponse
    {
        $templates = Template::query()->latest('id')->get()->map(fn (Template $template) => $this->payload($template));

        return response()->json(['data' => $templates]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'data' => ['required', 'array'],
        ]);

        $base = Str::slug($validated['name']) ?: 'template';
        $slug = $base;
        $count = 2;

        while (Template::query()->where('slug', $slug)->exists()) {
            $slug = $base.'-'.$count;
            $count++;
        }

        $template = Template::create([
            'name' => $validated['name'],
            'slug' => $slug,
            'data' => $validated['data'],
            'schema_version' => config('pagebuilder.schema_version'),
        ]);

        return response()->json(['data' => $this->payload($template)], 201);
    }

    public function starters(): JsonResponse
    {
        $directory = dirname(__DIR__, 4).'/resources/templates';
        $templates = [];

        foreach (glob($directory.'/*.json') ?: [] as $file) {
            $decoded = json_decode((string) file_get_contents($file), true);

            if (! is_array($decoded) || ! is_array($decoded['data'] ?? null)) {
                continue;
            }

            $slug = pathinfo($file, PATHINFO_FILENAME);

            $templates[] = [
                'id' => 'starter-'.$slug,
                'name' => (string) ($decoded['name'] ?? Str::headline($slug)),
                'slug' => $slug,
                'data' => $decoded['data'],
                'schema_version' => (int) ($decoded['schema_version'] ?? 1),
                'created_at' => null,
            ];
        }

        return response()->json(['data' => $templates]);
    }

    public function destroy(Template $template): Response
    {
        $template->delete();

        return response()->noContent();
    }

    private function payload(Template $template): array
    {
        return [
            'id' => $template->id,
            'name' => $template->name,
            'slug' => $template->slug,
            'data' => $template->data,
            'schema_version' => $template->schema_version,
            'created_at' => $template->created_at?->toIso8601String(),
        ];
    }
}
