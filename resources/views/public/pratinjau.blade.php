<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>Pratinjau: {{ $konten->judul }}</title>
    <style>
        body{margin:0;font-family:system-ui,sans-serif;background:#e5e7eb;color:#1b2a22}
        header{display:flex;flex-wrap:wrap;gap:.75rem;align-items:center;justify-content:space-between;padding:.75rem 1rem;background:#0d3d25;color:#fff}
        a.tab{padding:.5rem 1rem;border-radius:.5rem;color:#fff;text-decoration:none;border:1px solid #ffffff55}
        a.tab[aria-current=true]{background:#14663c;border-color:#fff;font-weight:600}
        main{display:flex;justify-content:center;padding:1rem}
        iframe{border:0;background:#fff;box-shadow:0 2px 12px #0003;height:calc(100vh - 6.5rem);width:{{ $ponsel ? '390px' : '100%' }}}
    </style>
</head>
<body>
    <header>
        <strong>Pratinjau: {{ $konten->judul }} ({{ $konten->status->label() }})</strong>
        <nav aria-label="Lebar tampilan">
            <a class="tab" href="{{ $urlDesktop }}" @if (! $ponsel) aria-current="true" @endif>Desktop</a>
            <a class="tab" href="{{ $urlPonsel }}" @if ($ponsel) aria-current="true" @endif>Ponsel</a>
        </nav>
    </header>
    <main>
        <iframe src="{{ $isi }}" title="Pratinjau {{ $konten->judul }}"></iframe>
    </main>
</body>
</html>
