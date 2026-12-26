<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title')</title>
    <style>
        body { font-family: system-ui, sans-serif; background: #f8fafc; color: #0f172a; margin: 0; }
        main { max-width: 720px; margin: 0 auto; padding: 32px 16px; }
        h1 { font-size: 1.6rem; margin: 0 0 16px; }
        .card { background: #fff; border: 1px solid #e2e8f0; border-radius: 12px; padding: 24px; }
        label { display: block; font-size: .85rem; font-weight: 600; margin: 12px 0 4px; }
        input, select, textarea { width: 100%; box-sizing: border-box; padding: 8px 10px; border: 1px solid #cbd5e1; border-radius: 8px; font: inherit; }
        button { margin-top: 18px; background: #2563eb; color: #fff; border: 0; border-radius: 8px; padding: 10px 20px; font: inherit; font-weight: 600; cursor: pointer; }
        .alert { border-radius: 8px; padding: 10px 14px; margin-bottom: 14px; font-size: .9rem; }
        .ok { background: #ecfdf5; border: 1px solid #a7f3d0; color: #065f46; }
        .err { background: #fef2f2; border: 1px solid #fecaca; color: #991b1b; }
        .note { background: #f1f5f9; color: #334155; }
        .hp { position: absolute; left: -9999px; }
        dl { display: grid; grid-template-columns: 160px 1fr; gap: 8px 12px; margin: 0; }
        dt { color: #64748b; }
        dd { margin: 0; }
    </style>
</head>
<body>
<main>
    <h1>@yield('title')</h1>
    @if (session('status'))<div class="alert ok">{{ session('status') }}</div>@endif
    @if ($errors->any())
        <div class="alert err"><ul style="margin:0;padding-left:18px">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
    @endif
    @yield('content')
</main>
</body>
</html>
