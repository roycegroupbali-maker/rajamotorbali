@extends('layout')
@section('title', 'Tentang | '.config('company.name'))
@php $wa = 'https://wa.me/'.config('company.whatsapp'); @endphp
@section('hero')
<header class="page-head"><div class="wrap"><h1>Tentang kami</h1></div></header>
<link rel="stylesheet" href="{{ asset('css/landing.css') }}?v={{ filemtime(public_path('css/landing.css')) }}">
@endsection
@section('content')
<section class="two">
    <div>
        <h2>Kenapa servis di sini</h2>
        <p>Banyak pemilik mobil ragu ke bengkel karena tidak tahu apa yang dikerjakan dan berapa biayanya. Kami membuat prosesnya terbuka dari awal sampai serah terima.</p>
        <p><b>Biaya dijelaskan dulu.</b><br><span class="mute">Pengerjaan dimulai setelah Anda setuju.</span></p>
        <p><b>Proses bisa dipantau.</b><br><span class="mute">Cek tahap dan estimasi waktu dengan kode booking.</span></p>
        <p><b>Nota rinci.</b><br><span class="mute">Jasa dan suku cadang tertulis satu per satu.</span></p>
    </div>
    <div class="dark">
        <h2>Segera periksakan mobil jika</h2>
        <ul>
            <li>Lampu indikator di dashboard menyala</li>
            <li>Rem berdecit, bergetar, atau terasa dalam</li>
            <li>Suhu mesin naik tidak wajar</li>
            <li>Ada tetesan cairan di bawah mobil</li>
            <li>AC tidak dingin atau berbau</li>
            <li>Muncul bunyi baru dari mesin atau kaki-kaki</li>
        </ul>
        <a class="btn" href="{{ route('booking') }}">Booking pemeriksaan</a>
    </div>
</section>
<section id="faq">
    <h2>Pertanyaan yang sering diajukan</h2>
    <details class="box"><summary>Apakah harus booking dulu?</summary><p>Booking online memberi Anda nomor antrean untuk tanggal yang dipilih.</p></details>
    <details class="box"><summary>Bagaimana tahu mobil sudah selesai?</summary><p>Masukkan kode booking di halaman Cek status.</p></details>
    <details class="box"><summary>Berapa biayanya?</summary><p>Tergantung kerusakan dan suku cadang. Biaya dijelaskan sebelum dikerjakan.</p></details>
</section>
@endsection
@section('footer')
<a class="wa" href="{{ $wa }}" aria-label="Chat WhatsApp">Chat WA</a>
<script src="{{ asset('js/landing.js') }}?v={{ filemtime(public_path('js/landing.js')) }}"></script>
@endsection
