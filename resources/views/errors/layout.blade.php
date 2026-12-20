<!DOCTYPE html>
<html lang="id" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('code') · @yield('title')</title>
    <style>
        body{margin:0;min-height:100vh;display:flex;align-items:center;justify-content:center;background:#f4f6fa;color:#0f172a;font-family:"Plus Jakarta Sans",ui-sans-serif,system-ui,-apple-system,"Segoe UI",sans-serif}
        main{max-width:28rem;padding:2rem;text-align:left}
        .code{font-size:.875rem;font-weight:600;color:#2648d8;letter-spacing:.05em}
        h1{margin:.5rem 0 0;font-size:1.5rem;font-weight:600}
        p{margin:.75rem 0 0;color:#475569;line-height:1.6;font-size:.9375rem}
        .actions{margin-top:1.75rem;display:flex;gap:.5rem;flex-wrap:wrap}
        a{display:inline-flex;align-items:center;border-radius:.375rem;padding:.5rem .875rem;font-size:.875rem;font-weight:600;text-decoration:none}
        .primary{background:#2648d8;color:#fff}.primary:hover{background:#1f39b4}
        .secondary{border:1px solid #cbd5e1;background:#fff;color:#334155}.secondary:hover{background:#f8fafc}
    </style>
</head>
<body>
<main>
    <p class="code">Kesalahan @yield('code')</p>
    <h1>@yield('title')</h1>
    <p>@yield('message')</p>
    <div class="actions">
        <a href="{{ url('/dashboard') }}" class="primary">Kembali ke dashboard</a>
        <a href="javascript:history.back()" class="secondary">Halaman sebelumnya</a>
    </div>
</main>
</body>
</html>
