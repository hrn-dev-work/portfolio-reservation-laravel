<!DOCTYPE html>
<html lang="ja">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title') | {{ config('shop.name') }}</title>
    <style>
        :root { --main: #2f7d6d; --main-soft: #e6f2ef; --text: #1f2933; --muted: #66727f; --line: #e3e7eb; --bg: #f6f7f5; --danger: #c0392b; }
        * { box-sizing: border-box; }
        body { margin: 0; font-family: system-ui, "Hiragino Sans", "Noto Sans JP", sans-serif; color: var(--text); background: var(--bg); line-height: 1.7; font-size: 15px; }
        a { color: var(--main); }
        header.top { background: #fff; border-bottom: 1px solid var(--line); padding: 0 24px; display: flex; align-items: center; gap: 24px; height: 56px; }
        header.top .brand { font-weight: 700; }
        header.top .brand small { color: var(--muted); font-weight: 400; margin-left: 6px; font-size: .8rem; }
        header.top nav { display: flex; gap: 4px; }
        header.top nav a { text-decoration: none; color: var(--text); padding: 6px 12px; border-radius: 6px; }
        header.top nav a.on { background: var(--main-soft); color: var(--main); font-weight: 700; }
        header.top form { margin-left: auto; }
        main { max-width: 1180px; margin: 28px auto; padding: 0 20px; }
        main.narrow { max-width: 720px; }
        h1 { font-size: 1.35rem; margin: 0 0 16px; }
        .card { background: #fff; border: 1px solid var(--line); border-radius: 10px; padding: 24px; margin-bottom: 16px; }
        .row { display: flex; gap: 12px; align-items: center; flex-wrap: wrap; }
        .spacer { flex: 1; }
        .btn { display: inline-block; border: 0; border-radius: 7px; padding: 8px 16px; background: var(--main); color: #fff; text-decoration: none; font-size: .95rem; cursor: pointer; font-weight: 600; }
        .btn.sub { background: #fff; color: var(--text); border: 1px solid #cfd6dc; font-weight: 400; }
        .btn.danger { background: #fff; color: var(--danger); border: 1px solid #e9b6b0; font-weight: 400; padding: 4px 10px; font-size: .85rem; }
        .btn.link { background: none; color: var(--muted); padding: 0; font-weight: 400; }
        label { display: block; font-weight: 600; margin: 14px 0 6px; }
        input[type=text], input[type=email], input[type=password], input[type=number], input[type=date], input[type=search], select, textarea { width: 100%; padding: 9px 11px; border: 1px solid #cfd6dc; border-radius: 7px; font-size: 1rem; font-family: inherit; background: #fff; }
        textarea { min-height: 90px; }
        .error { color: var(--danger); font-size: .88rem; margin: 4px 0 0; }
        .alert { background: #fdecea; color: var(--danger); border: 1px solid #f5c6c0; border-radius: 8px; padding: 10px 14px; margin-bottom: 16px; }
        .flash { background: var(--main-soft); color: var(--main); border-radius: 8px; padding: 10px 14px; margin-bottom: 16px; font-weight: 600; }
        table { width: 100%; border-collapse: collapse; background: #fff; }
        th, td { padding: 10px 12px; border-bottom: 1px solid var(--line); text-align: left; vertical-align: top; }
        th { background: #f1f4f3; font-size: .88rem; white-space: nowrap; }
        .muted { color: var(--muted); font-size: .88rem; }
        .tag { display: inline-block; padding: 1px 8px; border-radius: 999px; font-size: .78rem; background: #eef1f3; color: var(--muted); }
        .tag.web { background: #e8f0fe; color: #2a5bd7; }
        .tag.cancel { background: #f4e4e2; color: var(--danger); }
        nav[role=navigation] { margin-top: 12px; }
        footer { text-align: center; color: var(--muted); font-size: .8rem; margin: 40px 0; }
        @yield('style')
    </style>
</head>
<body>
@yield('header')
<main class="@yield('main_class')">
    @if (session('status'))<div class="flash">{{ session('status') }}</div>@endif
    @yield('content')
</main>
<footer>このサイトはポートフォリオ用の架空のデモです。登場する店舗・人物はすべて架空です。</footer>
</body>
</html>
