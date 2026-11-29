<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <meta name="theme-color" content="#050505">
    <link rel="icon" href="/favicon.svg" type="image/svg+xml">
    <title>@yield('title') · STIGMACULT</title>
    <style>
        html, body { height: 100%; margin: 0; }
        body { background: #050505; color: #bfc3c7; font: 16px/1.55 system-ui, -apple-system, "Segoe UI", sans-serif; display: flex; align-items: center; justify-content: center; text-align: center; padding: 24px; box-sizing: border-box; }
        main { max-width: 420px; }
        .mark { width: 56px; height: 56px; color: #00b2a9; }
        .code { margin: 28px 0 0; font: 600 12px/1 ui-monospace, monospace; letter-spacing: .3em; color: #00b2a9; }
        h1 { color: #fff; font-size: 22px; letter-spacing: .08em; text-transform: uppercase; margin: 12px 0 10px; }
        p { margin: 0 0 28px; }
        .actions { display: flex; gap: 10px; justify-content: center; flex-wrap: wrap; }
        a, button { display: inline-block; border-radius: 8px; padding: 12px 20px; font: 600 14px/1 system-ui, sans-serif; text-decoration: none; cursor: pointer; }
        .primary { background: #00b2a9; color: #050505; border: 0; }
        .ghost { background: transparent; color: #fff; border: 1px solid #1f2527; }
        .ghost:hover { border-color: #00b2a9; }
    </style>
</head>
<body>
    <main>
        <svg class="mark" viewBox="0 0 100 100" fill="currentColor" aria-hidden="true"><path d="M14 12H86L78 25H40L60 50L40 75H60L54 65L64 59L86 88H14L44 50Z"/></svg>
        <p class="code">@yield('code')</p>
        <h1>@yield('title')</h1>
        <p>@yield('message')</p>
        <div class="actions">
            @section('actions')
                <a class="primary" href="/">{{ __('Go to the home page') }}</a>
            @show
        </div>
    </main>
</body>
</html>
