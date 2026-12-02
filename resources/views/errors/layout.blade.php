{{--
    Self-contained on purpose: no database, session, signed-in user, Livewire or built assets,
    so it still renders when one of those is what failed. The logo is a plain static file.
--}}
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="robots" content="noindex">
        <meta name="theme-color" content="#0f172a">
        <title>{{ $code }} {{ $title }} - {{ config('app.name') }}</title>
        <link rel="icon" href="/favicon.svg" type="image/svg+xml">
        <style>
            :root { --bg: #eaf3f7; --card: rgba(255,255,255,.92); --line: rgba(15,23,42,.08); --text: #0f172a; --muted: #475a70; }
            @media (prefers-color-scheme: dark) {
                :root { --bg: #020617; --card: rgba(15,23,42,.78); --line: rgba(148,163,184,.16); --text: #f6f9fc; --muted: #8fa3b8; }
            }
            * { box-sizing: border-box; }
            body {
                margin: 0; min-height: 100vh; display: grid; place-items: center; padding: 16px; color: var(--text);
                font-family: ui-sans-serif, system-ui, -apple-system, "Segoe UI", sans-serif;
                background-color: var(--bg);
                background-image: radial-gradient(48rem 30rem at 92% -6%, rgba(6,182,212,.22), transparent 62%),
                                  radial-gradient(42rem 32rem at -6% 8%, rgba(16,185,129,.20), transparent 58%),
                                  radial-gradient(38rem 28rem at 60% 112%, rgba(59,130,246,.18), transparent 62%);
            }
            main { width: 100%; max-width: 30rem; padding: 40px 32px; text-align: center; background: var(--card); border-radius: 2rem; box-shadow: 0 24px 60px -24px rgba(15,23,42,.35), 0 0 0 1px var(--line); }
            img { width: 4.5rem; height: 4.5rem; filter: drop-shadow(0 6px 18px rgba(6,182,212,.4)); }
            .code { margin: 18px 0 0; font-size: 4.5rem; font-weight: 800; line-height: 1; letter-spacing: -.03em;
                    background: linear-gradient(135deg, #10b981, #06b6d4 55%, #3b82f6); -webkit-background-clip: text; background-clip: text; color: transparent; }
            h1 { margin: 14px 0 8px; font-size: 1.4rem; }
            p { margin: 0; line-height: 1.6; color: var(--muted); }
            a { display: inline-block; margin-top: 28px; padding: 12px 26px; border-radius: 999px; color: #fff; font-weight: 700; text-decoration: none;
                background: linear-gradient(135deg, #10b981, #06b6d4 55%, #3b82f6); box-shadow: 0 10px 24px -10px rgba(6,182,212,.7); }
            a:focus-visible { outline: 3px solid #06b6d4; outline-offset: 3px; }
            small { display: block; margin-top: 22px; color: var(--muted); font-size: .8rem; }
        </style>
    </head>
    <body>
        <main>
            <img src="{{ asset('logo.svg') }}" alt="">
            <p class="code">{{ $code }}</p>
            <h1>{{ $title }}</h1>
            <p>{{ $message }}</p>
            @if ($showHomeLink ?? true)
                <a href="{{ url('/') }}">{{ __('Go to the start page') }}</a>
            @endif
            <small>{{ config('app.name') }}</small>
        </main>
    </body>
</html>
