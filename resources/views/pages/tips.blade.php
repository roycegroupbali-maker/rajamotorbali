@extends('layout')
@section('title', 'Tips | '.config('company.name'))
@php $wa = 'https://wa.me/'.config('company.whatsapp'); @endphp
@section('hero')
<header class="page-head"><div class="wrap"><h1>Tips perawatan</h1></div></header>
<link rel="stylesheet" href="{{ asset('css/landing.css') }}?v={{ filemtime(public_path('css/landing.css')) }}">
@endsection
@section('content')
<section id="tips">
    <h2>Tips perawatan mobil</h2>
    <p class="mute">Bacaan singkat supaya mobil tetap sehat di antara jadwal servis.</p>
    <div class="grid">
        @foreach (config('articles') as $slug => $article)
        <a class="box tip" href="{{ route('article', $slug) }}"><span>{{ sprintf('%02d', $loop->iteration) }}</span><h3>{{ $article['title'] }}</h3><p class="mute">{{ $article['intro'] }}</p><b>Baca selengkapnya →</b></a>
        @endforeach
    </div>
</section>
@endsection
@section('footer')
<a class="wa" href="{{ $wa }}" aria-label="Chat WhatsApp">Chat WA</a>
<script src="{{ asset('js/landing.js') }}?v={{ filemtime(public_path('js/landing.js')) }}"></script>
@endsection
