@extends('layout')
@section('title', 'Portofolio | '.config('company.name'))
@section('hero')
<header class="page-head"><div class="wrap"><h1>Portofolio pekerjaan</h1></div></header>
<link rel="stylesheet" href="{{ asset('css/landing.css') }}?v={{ filemtime(public_path('css/landing.css')) }}">
@endsection
@section('content')
@php $photos = preg_grep('/\.(png|jpe?g|webp)$/i', glob(public_path('img/portfolio/*')) ?: []); @endphp
<div class="gallery">
    @forelse ($photos as $photo)
        @php $caption = \Illuminate\Support\Str::of(pathinfo($photo, PATHINFO_FILENAME))->before('--')->replace(['-', '_'], ' ')->ucfirst(); @endphp
        <figure class="box"><img src="{{ asset('img/portfolio/'.rawurlencode(basename($photo))) }}" alt="{{ $caption }}" loading="lazy"><figcaption>{{ $caption }}</figcaption></figure>
    @empty
        <div class="box">Foto pekerjaan kami segera hadir.</div>
    @endforelse
</div>
@endsection
