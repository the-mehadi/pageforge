@php
    $fields = is_array($props['fields'] ?? null) ? $props['fields'] : [];
    $submitLabel = trim((string) ($props['submitLabel'] ?? '')) ?: 'Submit';
    $blockId = (string) ($props['id'] ?? '');
    $action = $blockId !== '' && ! empty($pageSlug) && \Illuminate\Support\Facades\Route::has('pagebuilder.public.forms.submit')
        ? route('pagebuilder.public.forms.submit', ['slug' => $pageSlug, 'blockId' => $blockId])
        : null;
@endphp
@if ($action)
    <form class="pb-form" method="POST" action="{{ $action }}">
        @csrf
        <div class="pb-form__hp" aria-hidden="true">
            <label for="{{ $blockId }}-website">Website</label>
            <input id="{{ $blockId }}-website" type="text" name="website" tabindex="-1" autocomplete="off">
        </div>
        @if ($errors->any())
            <div class="pb-form__errors" role="alert">
                <ul>
                    @foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach
                </ul>
            </div>
        @endif
        @foreach ($fields as $index => $field)
            @php
                $field = is_array($field) ? $field : [];
                $label = trim((string) ($field['label'] ?? '')) ?: 'Field '.($index + 1);
                $type = in_array($field['type'] ?? 'text', ['text', 'email', 'textarea'], true) ? $field['type'] : 'text';
                $required = in_array($field['required'] ?? 'no', ['yes', true, '1', 1], true);
                $key = 'field_'.$index;
            @endphp
            <div class="pb-form__field">
                <label for="{{ $blockId }}-{{ $key }}">{{ $label }}@if ($required)<span aria-hidden="true"> *</span>@endif</label>
                @if ($type === 'textarea')
                    <textarea id="{{ $blockId }}-{{ $key }}" name="fields[{{ $key }}]" rows="4"@if ($required) required @endif>{{ old('fields.'.$key, '') }}</textarea>
                @else
                    <input id="{{ $blockId }}-{{ $key }}" name="fields[{{ $key }}]" type="{{ $type }}" value="{{ old('fields.'.$key, '') }}"@if ($required) required @endif>
                @endif
            </div>
        @endforeach
        <button class="pb-button pb-button--solid pb-button--medium" type="submit">{{ $submitLabel }}</button>
    </form>
@else
    <div class="pb-form__placeholder">Form</div>
@endif
