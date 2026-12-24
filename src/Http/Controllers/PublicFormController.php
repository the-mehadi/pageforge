<?php

namespace Pageforge\PageBuilder\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Pageforge\PageBuilder\Models\FormSubmission;
use Pageforge\PageBuilder\Models\Page;
use Throwable;

class PublicFormController extends Controller
{
    public function submit(Request $request, string $slug, string $blockId)
    {
        $page = Page::query()->where('slug', $slug)->published()->first();

        if (! $page) {
            abort(404);
        }

        $data = $page->publishedData();
        $block = $this->findBlock($data, $blockId);

        if (! $block || ($block['type'] ?? null) !== 'Form') {
            abort(404);
        }

        $props = is_array($block['props'] ?? null) ? $block['props'] : [];
        $fields = $this->normalizeFields($props['fields'] ?? []);
        $successMessage = trim((string) ($props['successMessage'] ?? '')) ?: 'Thank you! Your submission has been received.';

        if ($request->filled('website')) {
            return redirect()->back()->with('pagebuilder_form_success', $successMessage);
        }

        $ip = (string) ($request->ip() ?: 'unknown');
        $limiterKey = 'pageforge-form:'.$ip;

        if (RateLimiter::tooManyAttempts($limiterKey, 10)) {
            return redirect()->back()->with('pagebuilder_form_error', 'Too many submissions. Please try again later.');
        }

        $rules = [];
        $attributes = [];

        foreach ($fields as $index => $field) {
            $key = 'fields.field_'.$index;
            $rules[$key] = [
                $field['required'] ? 'required' : 'nullable',
                'string',
                'max:2000',
            ];

            if ($field['type'] === 'email') {
                $rules[$key][] = 'email';
            }

            $attributes[$key] = $field['label'];
        }

        $validated = $request->validate($rules, [], $attributes);
        RateLimiter::hit($limiterKey, 60);

        $values = [];

        foreach ($fields as $index => $field) {
            $values[] = [
                'label' => $field['label'],
                'value' => (string) ($validated['fields']['field_'.$index] ?? ''),
            ];
        }

        FormSubmission::create([
            'page_id' => $page->id,
            'block_id' => $blockId,
            'data' => ['fields' => $values],
            'ip_address' => $request->ip(),
            'user_agent' => mb_substr((string) $request->userAgent(), 0, 500),
        ]);

        $emailTo = trim((string) ($props['emailTo'] ?? ''));

        if ($emailTo !== '' && filter_var($emailTo, FILTER_VALIDATE_EMAIL) !== false) {
            try {
                $lines = ['New form submission on '.$page->title, ''];

                foreach ($values as $value) {
                    $lines[] = $value['label'].': '.$value['value'];
                }

                Mail::raw(implode("\n", $lines), function ($message) use ($emailTo, $page) {
                    $message->to($emailTo)->subject('New form submission: '.$page->title);
                });
            } catch (Throwable) {
                // Submission is already stored; never fail the visitor's request on mail errors.
            }
        }

        return redirect()->back()->with('pagebuilder_form_success', $successMessage);
    }

    private function normalizeFields(mixed $fields): array
    {
        if (! is_array($fields)) {
            return [];
        }

        $normalized = [];

        foreach ($fields as $index => $field) {
            if (! is_array($field)) {
                continue;
            }

            $label = trim((string) ($field['label'] ?? '')) ?: 'Field '.($index + 1);
            $type = in_array($field['type'] ?? 'text', ['text', 'email', 'textarea'], true)
                ? $field['type']
                : 'text';
            $required = in_array($field['required'] ?? 'no', ['yes', true, '1', 1], true);

            $normalized[] = ['label' => $label, 'type' => $type, 'required' => $required];
        }

        return $normalized;
    }

    private function findBlock(mixed $value, string $blockId): ?array
    {
        if (! is_array($value)) {
            return null;
        }

        if (($value['props']['id'] ?? null) === $blockId && is_string($value['type'] ?? null)) {
            return $value;
        }

        foreach ($value as $item) {
            if (is_array($item)) {
                $found = $this->findBlock($item, $blockId);

                if ($found !== null) {
                    return $found;
                }
            }
        }

        return null;
    }
}
