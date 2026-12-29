@extends('layout')
@section('title', 'Lokasi | '.config('company.name'))
@php $wa = 'https://wa.me/'.config('company.whatsapp'); @endphp
@section('hero')
<header class="page-head"><div class="wrap"><h1>Lokasi kami</h1></div></header>
<link rel="stylesheet" href="{{ asset('css/landing.css') }}?v={{ filemtime(public_path('css/landing.css')) }}">
@endsection
@section('content')
<section id="peta">
    <h2>Peta jaringan kami</h2>
    <p class="mute">Pilih lokasi untuk melihatnya di peta.</p>
    <div class="map box">
        <div class="places">
            @foreach (config('showcase.locations') as $name => $query)
            <button type="button" data-map="https://maps.google.com/maps?q={{ urlencode($query) }}&z=14&output=embed" @class(['on' => $loop->first])>{{ $name }}</button>
            @endforeach
        </div>
        <iframe id="map" title="Peta lokasi" loading="lazy" src="https://maps.google.com/maps?q={{ urlencode(collect(config('showcase.locations'))->first()) }}&z=14&output=embed"></iframe>
    </div>
</section>
@endsection
@section('footer')
<a class="wa" href="{{ $wa }}" aria-label="Chat WhatsApp">Chat WA</a>
<script src="{{ asset('js/landing.js') }}?v={{ filemtime(public_path('js/landing.js')) }}"></script>
@endsection
