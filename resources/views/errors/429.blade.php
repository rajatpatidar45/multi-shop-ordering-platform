<!DOCTYPE html>
<html lang="nl">
<head>
    <meta charset="UTF-8">
    <title>Te veel verzoeken</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    @php
        $shop = request()->attributes->get('shop');
        $shop = $shop instanceof \App\Models\Shop ? $shop : null;

        if (! $shop) {
            $host = strtolower(trim((string) request()->getHost()));
            if ($host !== '') {
                $shop = \App\Models\Shop::query()
                    ->whereRaw('LOWER(domain_host) = ?', [$host])
                    ->first();
            }
        }

        if (! $shop && app()->environment('local')) {
            $localShopId = (int) config('admin.local_shop_id', 0);
            if ($localShopId > 0) {
                $shop = \App\Models\Shop::query()->find($localShopId);
            }
        }

        $accentColor = $shop?->accentColor() ?? \App\Utils\AppSettingKeys::DEFAULT_ACCENT_COLOR;
        $buttonFontColor = $shop?->buttonFontColor() ?? \App\Utils\AppSettingKeys::DEFAULT_BUTTON_FONT_COLOR;
    @endphp
<style>
    :root {
        --accent-color: {{ $accentColor }};
        --button-font-color: {{ $buttonFontColor }};
    }

    * {
        box-sizing: border-box;
        margin: 0;
        padding: 0;
        font-family: Arial, sans-serif;
    }

    body {
        min-height: 100vh;
        background: linear-gradient(135deg, #f3f4f6, #e5e7eb);
        display: flex;
        align-items: center;
        justify-content: center;
        color: #1f2937;
        padding: 20px;
    }

    .error-card {
        max-width: 520px;
        width: 100%;
        background: #ffffff;
        border-radius: 24px;
        padding: 48px 36px;
        text-align: center;
        box-shadow: 0 30px 90px rgba(0, 0, 0, 0.14);
        border: 1px solid rgba(0, 0, 0, 0.04);
    }

    .code {
        font-size: 86px;
        font-weight: 800;
        color: var(--accent-color);
        margin-bottom: 10px;
        letter-spacing: 2px;
    }

    h1 {
        font-size: 28px;
        font-weight: 700;
        margin-bottom: 14px;
        color: #1f2937;
    }

    p {
        color: #4b5563;
        font-size: 16px;
        line-height: 1.6;
        margin-bottom: 30px;
    }

    .btn {
        display: inline-block;
        background: var(--accent-color);
        color: var(--button-font-color);
        padding: 13px 28px;
        border-radius: 999px;
        text-decoration: none;
        font-weight: 700;
        box-shadow: 0 12px 28px color-mix(in srgb, var(--accent-color) 35%, transparent);
    }

    @media (max-width: 576px) {
        .error-card {
            padding: 38px 24px;
        }

        .code {
            font-size: 68px;
        }

        h1 {
            font-size: 24px;
        }

        p {
            font-size: 15px;
        }
    }
</style>
</head>
<body>

<div class="error-card">
    <div class="code">429</div>

    <h1>Te veel verzoeken</h1>

    <p>
        Je hebt te veel verzoeken in korte tijd verzonden.
        Probeer het over een paar seconden opnieuw.
    </p>

    <a href="{{ url()->previous() }}" class="btn">
        Ga terug
    </a>
</div>

</body>
</html>
