<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="robots" content="noindex, nofollow">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <title>{{ $seoTitle ?: config('app.name', 'Laravel') }}</title>
        @if(!empty($seoDescription))
            <meta name="description" content="{{ $seoDescription }}">
        @endif
        @if(!empty($seoKeywords))
            <meta name="keywords" content="{{ $seoKeywords }}">
        @endif
        <meta property="og:title" content="{{ $seoTitle ?: config('app.name', 'Laravel') }}">
        @if(!empty($seoDescription))
            <meta property="og:description" content="{{ $seoDescription }}">
        @endif
        @if(!empty($seoOgImageUrl))
            <meta property="og:image" content="{{ $seoOgImageUrl }}">
        @endif
        @if(!empty($seoFaviconUrl))
            <link rel="icon" href="{{ $seoFaviconUrl }}">
            <link rel="shortcut icon" href="{{ $seoFaviconUrl }}">
            <link rel="apple-touch-icon" href="{{ $seoFaviconUrl }}">
        @endif
        <!-- <link rel="stylesheet" href="/assets/css/style.css"> -->
        @viteReactRefresh
        @vite(['resources/css/app.css', 'resources/js/index.tsx'])
    </head>
    <body>
        <script>
            window.shop_data = @json($shop);
            window.api_encrypt_ids = @json(config('api.encrypt_ids'));
            window.shop_accent_color = @json($accentColor);
            window.shop_button_font_color = @json($buttonFontColor);
            window.turnstile_site_key = @json($turnstileSiteKey ?? '');
        </script>
        <div id="root"></div>
    </body>
</html>
