@extends('layouts.app')

@section('content')
    <style>
        @import url('https://fonts.bunny.net/css?family=space-grotesk:500,700|dm-sans:400,500');

        :root {
            --ds-bg-a: #f4f7fb;
            --ds-bg-b: #fdf6ec;
            --ds-ink: #162032;
            --ds-muted: #5a687d;
            --ds-accent: #0f766e;
            --ds-accent-ink: #ffffff;
            --ds-card: #ffffffd6;
            --ds-ring: #0f766e22;
        }

        .download-status-page {
            min-height: calc(100vh - 120px);
            display: grid;
            place-items: center;
            padding: 28px 16px;
            background:
                radial-gradient(circle at 10% 10%, #bee3db88 0%, transparent 36%),
                radial-gradient(circle at 88% 82%, #f59e0b22 0%, transparent 34%),
                linear-gradient(135deg, var(--ds-bg-a), var(--ds-bg-b));
        }

        .download-status-card {
            width: min(780px, 100%);
            border-radius: 24px;
            border: 1px solid #ffffff;
            background: var(--ds-card);
            box-shadow: 0 20px 50px #08152a22;
            backdrop-filter: blur(6px);
            overflow: hidden;
            animation: card-in .5s ease-out;
        }

        .download-status-inner {
            padding: 36px 24px;
        }

        .download-status-badge {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            border-radius: 999px;
            background: var(--ds-ring);
            color: var(--ds-accent);
            font: 700 12px/1 'Space Grotesk', sans-serif;
            letter-spacing: .08em;
            text-transform: uppercase;
            padding: 9px 13px;
            margin-bottom: 18px;
        }

        .download-status-title {
            font: 700 clamp(1.6rem, 4.4vw, 2.55rem)/1.1 'Space Grotesk', sans-serif;
            color: var(--ds-ink);
            margin-bottom: 10px;
        }

        .download-status-text {
            font: 500 1.02rem/1.7 'DM Sans', sans-serif;
            color: var(--ds-muted);
            max-width: 58ch;
            margin-bottom: 22px;
        }

        .download-status-actions {
            display: flex;
            flex-wrap: wrap;
            gap: 12px;
        }

        .download-status-btn {
            text-decoration: none;
            border: 0;
            border-radius: 12px;
            padding: 12px 18px;
            font: 700 0.92rem/1 'Space Grotesk', sans-serif;
            letter-spacing: .02em;
            transition: transform .2s ease, box-shadow .2s ease;
        }

        .download-status-btn-primary {
            background: var(--ds-accent);
            color: var(--ds-accent-ink);
            box-shadow: 0 8px 24px #0f766e3b;
        }

        .download-status-btn-primary:hover {
            transform: translateY(-1px);
            box-shadow: 0 12px 24px #0f766e4d;
            color: var(--ds-accent-ink);
        }

        .download-status-btn-secondary {
            background: #ffffff;
            color: #1e293b;
            border: 1px solid #dbe2ea;
        }

        .download-status-btn-secondary:hover {
            transform: translateY(-1px);
            color: #1e293b;
        }

        @keyframes card-in {
            from {
                opacity: 0;
                transform: translateY(8px) scale(.99);
            }
            to {
                opacity: 1;
                transform: translateY(0) scale(1);
            }
        }

        @media (min-width: 768px) {
            .download-status-inner {
                padding: 48px 44px;
            }
        }
    </style>

    <section class="download-status-page">
        <div class="download-status-card">
            <div class="download-status-inner">
                <div class="download-status-badge">Status {{ $statusCode }}</div>
                <h1 class="download-status-title">{{ $title }}</h1>
                <p class="download-status-text">{{ $message }}</p>
                <div class="download-status-actions">
                    <a href="{{ url('/') }}" class="download-status-btn download-status-btn-primary">Go to Home</a>
                </div>
            </div>
        </div>
    </section>
@endsection
