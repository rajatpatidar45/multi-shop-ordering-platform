<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <title>{{ config('app.name', 'Laravel') }}</title>
        <!-- <link rel="stylesheet" href="/assets/css/style.css"> -->
        @viteReactRefresh
        @vite(['resources/css/app.css', 'resources/js/index.tsx'])
    </head>
    <body>
        <script>
            window.shop_data = @json($shop);
            window.shop_accent_color = @json($accentColor);
            window.turnstile_site_key = @json($turnstileSiteKey ?? '');
        </script>
        <div id="root"></div>
    </body>
</html>
