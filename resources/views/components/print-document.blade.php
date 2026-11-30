@props(['title', 'reference' => null, 'issuer' => null, 'generatedDate' => null])

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title }}{{ $reference ? ' · '.$reference : '' }}</title>
    @vite('resources/css/print-document.css')
</head>
<body @class(['embedded' => request()->boolean('preview')]) data-print-document>
    @unless (request()->boolean('preview'))
        <div class="document-toolbar"><button type="button" onclick="window.print()">{{ __('Print / save PDF') }}</button></div>
    @endunless
    <main class="document">
        <header class="document-header">
            <img class="document-logo" src="{{ asset('assets/aquaflow-banner-image.png') }}" alt="AquaFlow" width="200" height="65">
            <div class="document-issuer">{{ $issuer ?? app(\App\Actions\PlatformSettings::class)->get('platform_name') }}</div>
        </header>
        <div class="document-title">
            <h1>{{ $title }}</h1>
            @if ($reference)<p class="document-reference">{{ $reference }}</p>@endif
        </div>
        {{ $slot }}
        <footer class="document-footer">
            <span>{{ __('AquaFlow · Water Management System') }}</span>
            <span>{{ __('Generated :date', ['date' => $generatedDate ?? now()->format(app(\App\Actions\PlatformSettings::class)->get('date_format').' g:i A')]) }}</span>
        </footer>
    </main>
</body>
</html>
