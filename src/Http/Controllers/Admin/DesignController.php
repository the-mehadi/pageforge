<?php

namespace Pageforge\PageBuilder\Http\Controllers\Admin;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Pageforge\PageBuilder\Models\Page;
use Pageforge\PageBuilder\Models\Setting;

class DesignController extends Controller
{
    public function show(): JsonResponse
    {
        return response()->json(['data' => $this->design()]);
    }

    public function update(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'colors' => ['sometimes', 'array'],
            'colors.primary' => ['nullable', 'string', 'max:100'],
            'colors.text' => ['nullable', 'string', 'max:100'],
            'fonts' => ['sometimes', 'array'],
            'fonts.base' => ['nullable', 'string', 'max:200'],
        ]);

        $design = array_replace_recursive($this->design(), $validated);
        Setting::setValue('design', $design);

        Page::query()->published()->get()->each->forgetCache();

        return response()->json(['data' => $design]);
    }

    private function design(): array
    {
        $defaults = [
            'colors' => [
                'primary' => '#1f5fd1',
                'text' => '#1a1a1a',
            ],
            'fonts' => [
                'base' => 'system-ui, -apple-system, "Segoe UI", sans-serif',
            ],
        ];

        return array_replace_recursive($defaults, Setting::getValue('design', []));
    }
}
