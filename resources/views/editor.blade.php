<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>PageForge</title>
    <link rel="stylesheet" href="{{ asset('vendor/pagebuilder/pagebuilder-editor.css') }}">
</head>
<body>
    @php
        $themeId = request()->integer('theme');
        $popupId = request()->integer('popup');
        $editorMode = $themeId ? 'theme' : ($popupId ? 'popup' : 'page');
        $editorItemId = $themeId ?: ($popupId ?: '');
    @endphp
    <div
        id="pagebuilder-editor"
        role="main"
        aria-label="PageForge editor"
        data-api-base="{{ url(config('pagebuilder.editor.prefix').'/api') }}"
        data-page-id="{{ request()->integer('page') ?: '' }}"
        data-editor-mode="{{ $editorMode }}"
        data-item-id="{{ $editorItemId }}"
        data-csrf-token="{{ csrf_token() }}"
    >Loading editor...</div>
    <script type="module" src="{{ asset('vendor/pagebuilder/pagebuilder-editor.js') }}"></script>
</body>
</html>
