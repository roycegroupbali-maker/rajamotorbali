<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', config('company.name'))</title>
    <link rel="icon" href="{{ asset('img/icon.png') }}">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;700;800&display=swap" rel="stylesheet">
    <link href="{{ asset('css/app.css') }}?v={{ filemtime(public_path('css/app.css')) }}" rel="stylesheet">
</head>
<body @class(['admin' => auth()->check() && request()->is('admin*')])>
<nav class="bar">
    <a class="brand" href="/"><img src="{{ asset('img/logo.png') }}" alt="{{ config('company.name') }}"></a>
    @auth
        @php $low = \App\Models\Product::whereColumn('stock', '<=', 'min_stock')->count(); @endphp
        @foreach (['dashboard' => 'Beranda', 'bookings.index' => 'Antrean', 'invoices.index' => 'Nota', 'products.index' => 'Stok', 'cash.index' => 'Pembukuan'] as $route => $label)
            <a href="{{ route($route) }}" @class(['on' => request()->routeIs(Str::before($route, '.').'*')])>{{ $label }}@if ($route === 'products.index' && $low) <span class="badge batal">{{ $low }}</span>@endif</a>
        @endforeach
        <form method="post" action="{{ route('logout') }}">@csrf<button>Keluar</button></form>
    @else
        <a href="/#layanan">Layanan</a>
        <a href="{{ route('booking') }}">Booking antrean</a>
        <a href="{{ route('status') }}">Cek status</a>
        <a href="/#alur">Alur servis</a>
        <a href="/#tips">Tips</a>
        <a href="/#peta">Lokasi</a>
        <a href="/#mitra">Partner</a>
        <a href="/#kontak">Kontak</a>
        <a href="{{ route('login') }}">Login admin</a>
    @endauth
</nav>
@yield('hero')
<main>
    @auth
        @if (request()->is('admin*') && ! empty($low))<div class="msg err noprint"><b>Peringatan stok:</b> {{ $low }} barang harus di-restock. <a href="{{ route('dashboard') }}#restock">Lihat daftar</a></div>@endif
    @endauth
    @if (session('ok'))<div class="msg noprint">{{ session('ok') }}</div>@endif
    @if ($errors->any())<div class="msg err">{{ $errors->first() }}</div>@endif
    @yield('content')
</main>
@yield('footer')
@unless (request()->is('admin*'))
    @include('footer')
@endunless
</body>
</html>
