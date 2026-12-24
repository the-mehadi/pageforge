<?php

namespace Pageforge\PageBuilder\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PageRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'slug' => [
                'nullable',
                'string',
                'max:200',
                'alpha_dash',
                Rule::unique('pb_pages', 'slug')->ignore($this->route('page')),
            ],
            'data' => ['nullable', 'array'],
            'data.root' => ['nullable', 'array'],
            'data.content' => ['nullable', 'array'],
            'data.content.*' => ['array'],
            'data.content.*.type' => ['required', 'string', 'max:100'],
            'data.content.*.props' => ['nullable', 'array'],
            'meta' => ['nullable', 'array'],
            'expected_updated_at' => ['nullable', 'string', 'max:64'],
        ];
    }
}
