<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <meta name="theme-color" content="#050505">
    <link rel="icon" href="/favicon.ico" sizes="48x48">
    <title>@yield('title') · STIGMACULT</title>
    <style>
        html, body { height: 100%; margin: 0; }
        body { background: #050505; color: #bfc3c7; font: 16px/1.55 system-ui, -apple-system, "Segoe UI", sans-serif; display: flex; align-items: center; justify-content: center; text-align: center; padding: 24px; box-sizing: border-box; }
        main { max-width: 420px; }
        .mark { width: 56px; height: auto; }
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
        <img class="mark" src="/images/brand/symbol.png" width="512" height="482" alt="">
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
