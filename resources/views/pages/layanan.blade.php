@extends('layout')
@section('title', 'Layanan | '.config('company.name'))
@php $wa = 'https://wa.me/'.config('company.whatsapp'); @endphp
@section('hero')
<header class="page-head"><div class="wrap"><h1>Layanan bengkel</h1></div></header>
<link rel="stylesheet" href="{{ asset('css/landing.css') }}?v={{ filemtime(public_path('css/landing.css')) }}">
@endsection
@section('content')
@include('sections.layanan')
<section id="alur">
    <h2>Alur servis</h2>
    <ol class="grid steps">
        <li class="box"><b>Ceritakan keluhan</b><br><span class="mute">Datang langsung atau kirim pesan dulu.</span></li>
        <li class="box"><b>Pengecekan</b><br><span class="mute">Mekanik memeriksa dan memperkirakan biaya.</span></li>
        <li class="box"><b>Pengerjaan</b><br><span class="mute">Dikerjakan setelah Anda setuju.</span></li>
        <li class="box"><b>Nota dan serah terima</b><br><span class="mute">Cek hasilnya, lalu bayar sesuai nota.</span></li>
    </ol>
</section>
@endsection
@section('footer')
<a class="wa" href="{{ $wa }}" aria-label="Chat WhatsApp">Chat WA</a>
<script src="{{ asset('js/landing.js') }}?v={{ filemtime(public_path('js/landing.js')) }}"></script>
@endsection
