<?php

namespace Pageforge\PageBuilder\Http\Controllers\Admin;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Pageforge\PageBuilder\Widgets\WidgetRegistry;

class WidgetController extends Controller
{
    public function index(WidgetRegistry $registry): JsonResponse
    {
        return response()->json(['data' => $registry->definitions()]);
    }

    public function preview(Request $request, string $type, WidgetRegistry $registry): JsonResponse
    {
        $widget = $registry->get($type);

        if (! $widget) {
            abort(404);
        }

        $validated = $request->validate([
            'props' => ['nullable', 'array'],
        ]);

        $rendered = $widget->preview($validated['props'] ?? []);
        $html = is_string($rendered) ? $rendered : $rendered->render();

        return response()->json(['html' => $html]);
    }
}
