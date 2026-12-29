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
@include('sections.layanan')
@include('sections.kontak')
@include('sections.partner')
@endsection
@section('footer')
<a class="wa" href="{{ $wa }}" aria-label="Chat WhatsApp">Chat WA</a>
<script src="{{ asset('js/landing.js') }}?v={{ filemtime(public_path('js/landing.js')) }}"></script>
@endsection
