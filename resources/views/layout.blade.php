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
@php $panel = auth()->check() && request()->is('admin*'); if ($panel) { $low = \App\Models\Product::whereColumn('stock', '<=', 'min_stock')->count(); } @endphp
<nav @class(['nav', 'panel' => $panel, 'site' => ! $panel])>
    <a class="logo" href="/"><img src="{{ asset('img/logo.png') }}" alt="{{ config('company.name') }}"></a>
    <button type="button" class="toggle" aria-label="Buka menu" aria-expanded="false" onclick="this.setAttribute('aria-expanded', this.closest('nav').classList.toggle('open'))">☰ Menu</button>
    <div class="links">
        @if ($panel)
            @foreach (['dashboard' => 'Beranda', 'bookings.index' => 'Antrean', 'invoices.index' => 'Nota', 'products.index' => 'Stok', 'cash.index' => 'Pembukuan', 'expenses.index' => 'Biaya operasional', 'payroll.index' => 'Gaji karyawan', 'finance.index' => 'Laporan keuangan', 'sales.index' => 'Penjualan per kategori'] as $route => $label)
                <a href="{{ route($route) }}" @class(['on' => request()->routeIs(Str::before($route, '.').'*')])>{{ $label }}@if ($route === 'products.index' && $low) <span class="badge batal">{{ $low }}</span>@endif</a>
            @endforeach
            <details class="manage" @if (request()->is('admin/rekap*')) open @endif>
                <summary>Laporan Bulanan</summary>
                <a href="{{ route('rekap.daily') }}" @class(['on' => request()->routeIs('rekap.daily')])>Input harian</a>
                <a href="{{ route('rekap.monthly') }}" @class(['on' => request()->routeIs('rekap.monthly')])>Rekap bulanan</a>
            </details>
            <details class="manage" @if (request()->is('admin/website*')) open @endif>
                <summary>Manajemen Website</summary>
                @foreach (['hero' => 'Ganti hero', 'info' => 'Info bengkel', 'partner' => 'Partner', 'portofolio' => 'Portofolio', 'lokasi' => 'Lokasi peta'] as $key => $label)
                    <a href="{{ route('website', $key) }}" @class(['on' => request()->is('admin/website/'.$key)])>{{ $label }}</a>
                @endforeach
            </details>
            <a href="/">Lihat website</a>
            <form method="post" action="{{ route('logout') }}">@csrf<button>Keluar</button></form>
        @else
            @foreach (['/' => 'Beranda', 'layanan' => 'Layanan', 'portofolio' => 'Portofolio', 'tentang' => 'Tentang', 'tips' => 'Tips', 'lokasi' => 'Lokasi', 'status' => 'Cek status'] as $path => $label)
                <a href="{{ url($path) }}" @class(['on' => request()->is($path, $path.'/*')])>{{ $label }}</a>
            @endforeach
            <a class="btn" href="{{ route('booking') }}">Booking</a>
        @endif
    </div>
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
