<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title ?? 'PageForge' }}</title>
    @if (! empty($description))
        <meta name="description" content="{{ $description }}">
    @endif
    <link rel="stylesheet" href="{{ asset('vendor/pagebuilder/pagebuilder-public.css') }}">
    <style>{!! $styles ?? '' !!}</style>
</head>
<body>
    <main class="pb-public-page">
        {!! $content ?? '' !!}
    </main>
</body>
</html>
