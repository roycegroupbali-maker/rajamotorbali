@extends('layout')
@php $wa = 'https://wa.me/'.config('company.whatsapp'); @endphp
@section('hero')
<link rel="stylesheet" href="{{ asset('css/landing.css') }}?v={{ filemtime(public_path('css/landing.css')) }}">
@php $today = rescue(fn () => \App\Models\Booking::whereDate('date', today())->get(), collect(), false); @endphp
<header class="hero" @if (file_exists(public_path('img/bengkel.jpg'))) style="--photo:linear-gradient(90deg,#0d1730f2,#0d173099),url('/img/bengkel.jpg?v={{ filemtime(public_path('img/bengkel.jpg')) }}')" @endif>
    <div class="wrap">
        <div>
            <p class="eyebrow">Bengkel mobil di Bali</p>
            <h1>{{ config('company.hero_title', 'Perawatan mobil yang jelas biayanya, rapi pengerjaannya.') }}</h1>
            <p>{{ config('company.hero_text', 'Ambil nomor antrean dari rumah, pantau status perbaikan, dan terima nota rinci setelah selesai.') }}</p>
            <a class="btn" href="{{ route('booking') }}">Booking antrean</a>
            <a class="btn ghost" href="{{ route('status') }}">Cek status perbaikan</a>
            <ul class="points"><li><b>Antrean online</b>Pilih tanggal datang</li><li><b>Estimasi dulu</b>Dikerjakan setelah setuju</li><li><b>Nota rinci</b>Jasa dan suku cadang</li></ul>
        </div>
        <div class="info">
            <h2>Antrean hari ini</h2>
            <div class="stats">
                <div><b>{{ $today->where('status', 'menunggu')->count() }}</b>Menunggu</div>
                <div><b>{{ $today->whereIn('status', ['dicek', 'dikerjakan'])->count() }}</b>Dikerjakan</div>
                <div><b>{{ $today->whereIn('status', ['selesai', 'diambil'])->count() }}</b>Selesai</div>
            </div>
            <p><b>Jam buka</b><br>{{ config('company.hours') }}</p>
            <p><b>Alamat</b><br>{{ config('company.address') }}</p>
            <a class="btn" style="width:100%;text-align:center" href="{{ $wa }}">Tanya lewat WhatsApp</a>
        </div>
    </div>
</header>
@endsection
@section('content')
@php
    $photos = collect(preg_grep('/\.(png|jpe?g|webp)$/i', glob(public_path('img/portfolio/*')) ?: []))->sortByDesc(fn ($file) => filemtime($file));
    $products = rescue(fn () => \App\Models\Product::orderBy('name')->get(['name', 'sell_price', 'stock']), collect(), false);
    $hasPartners = ! empty(\App\Support\Site::all()['partners'] ?? []) || preg_grep('/\.(png|jpe?g|webp)$/i', glob(public_path('img/partners/*')) ?: []);
@endphp
<link rel="stylesheet" href="{{ asset('css/home.css') }}?v={{ filemtime(public_path('css/home.css')) }}">
<div class="home">
@include('sections.layanan')
<p class="more"><a class="btn" href="{{ url('layanan') }}">Lihat semua layanan</a></p>
@if ($photos->isNotEmpty())
<section id="portofolio">
    <div class="head"><div><h2>Portofolio pekerjaan</h2><p>Kilas pengerjaan yang sudah kami lakukan di bengkel.</p></div><a href="{{ url('portofolio') }}">Lihat semua portofolio</a></div>
    <div class="gallery">
        @foreach ($photos as $photo)
            @php $caption = \Illuminate\Support\Str::of(pathinfo($photo, PATHINFO_FILENAME))->before('--')->replace(['-', '_'], ' ')->ucfirst(); @endphp
            <figure class="box"><img src="{{ asset('img/portfolio/'.rawurlencode(basename($photo))) }}" alt="{{ $caption }}" loading="lazy"><figcaption>{{ $caption }}</figcaption></figure>
        @endforeach
    </div>
</section>
@endif
<section class="navy" id="tentang">
    <div class="split">
        <div>
            <h2>Kenapa servis di sini</h2>
            <p>Anda tahu apa yang dikerjakan dan berapa biayanya, dari awal sampai serah terima.</p>
            <a class="btn" href="{{ url('tentang') }}">Tentang kami</a>
        </div>
        <ul class="reasons">
            <li><b>Biaya dijelaskan dulu</b>Pengerjaan dimulai setelah Anda setuju.</li>
            <li><b>Proses bisa dipantau</b>Cek tahap dan estimasi waktu dengan kode booking.</li>
            <li><b>Nota rinci</b>Jasa dan suku cadang tertulis satu per satu.</li>
        </ul>
    </div>
</section>
<section class="soft" id="tips">
    <div class="head"><h2>Tips perawatan mobil</h2><a href="{{ url('tips') }}">Lihat semua tips</a></div>
    <div class="grid">
        @foreach (collect(config('articles'))->take(3) as $slug => $article)
        <a class="box post" href="{{ route('article', $slug) }}"><h3>{{ $article['title'] }}</h3><p class="mute">{{ $article['intro'] }}</p><span>Baca artikel</span></a>
        @endforeach
    </div>
</section>
<section id="peta">
    <div class="head"><h2>Lokasi kami</h2><a href="{{ url('lokasi') }}">Lihat halaman lokasi</a></div>
    <div class="map box">
        <div class="places">
            @foreach (config('showcase.locations') as $name => $query)
            <button type="button" data-map="https://maps.google.com/maps?q={{ urlencode($query) }}&z=14&output=embed" @class(['on' => $loop->first])>{{ $name }}</button>
            @endforeach
        </div>
        <iframe id="map" title="Peta lokasi" loading="lazy" src="https://maps.google.com/maps?q={{ urlencode(collect(config('showcase.locations'))->first()) }}&z=14&output=embed"></iframe>
    </div>
</section>
@if ($products->isNotEmpty())
<section class="soft" id="produk">
    <div class="head"><div><h2>Produk Raja Motor</h2><p>Suku cadang yang tersedia di bengkel. Tanyakan kecocokannya dengan mobil Anda.</p></div></div>
    <div class="grid">
        @foreach ($products as $product)
        <div class="box product"><h3>{{ $product->name }}</h3><b>Rp {{ number_format($product->sell_price, 0, ',', '.') }}</b><span class="mute">{{ $product->stock > 0 ? 'Tersedia' : 'Stok habis' }}</span><a href="{{ $wa }}?text={{ rawurlencode('Halo, saya mau tanya produk '.$product->name) }}">Tanya lewat WhatsApp</a></div>
        @endforeach
    </div>
</section>
@endif
<section id="status">
    <div class="split">
        <div><h2>Cek status perbaikan</h2><p>Masukkan kode booking Anda.</p></div>
        <form class="check" action="{{ route('status') }}"><input name="code" placeholder="Kode booking" aria-label="Kode booking" required><button>Cek status</button></form>
    </div>
</section>
@if ($hasPartners)
    @include('sections.partner')
@endif
</div>
@endsection
@section('footer')
<a class="wa" href="{{ $wa }}" aria-label="Chat WhatsApp">Chat WA</a>
<script src="{{ asset('js/landing.js') }}?v={{ filemtime(public_path('js/landing.js')) }}"></script>
@endsection
