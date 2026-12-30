<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title ?? 'PageForge' }}</title>
    @if (! empty($description))
        <meta name="description" content="{{ $description }}">
    @endif
    <meta property="og:title" content="{{ $title ?? 'PageForge' }}">
    @if (! empty($description))
        <meta property="og:description" content="{{ $description }}">
    @endif
    @if (! empty($ogImage))
        <meta property="og:image" content="{{ $ogImage }}">
    @endif
    <meta name="twitter:card" content="{{ ! empty($ogImage) ? 'summary_large_image' : 'summary' }}">
    <link rel="stylesheet" href="{{ asset('vendor/pagebuilder/pagebuilder-public.css') }}">
    <style>{!! $styles ?? '' !!}</style>
</head>
<body>
    @if (! empty($header))
        <header class="pb-page">{!! $header !!}</header>
    @endif
    <main class="pb-public-page">
        <div class="pb-page">
            @if (session('pagebuilder_form_success'))
                <div class="pb-form-message pb-form-message--success" role="status">{{ session('pagebuilder_form_success') }}</div>
            @endif
            @if (session('pagebuilder_form_error'))
                <div class="pb-form-message pb-form-message--error" role="alert">{{ session('pagebuilder_form_error') }}</div>
            @endif
            {!! $content ?? '' !!}
        </div>
    </main>
    @if (! empty($footer))
        <footer class="pb-page">{!! $footer !!}</footer>
    @endif
    {!! $popups ?? '' !!}
    @if (! empty($popups))
        <script defer src="{{ asset('vendor/pagebuilder/pagebuilder-popups.js') }}"></script>
    @endif
</body>
</html>
