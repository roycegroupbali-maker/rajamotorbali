@extends('layout')
@php $wa = 'https://wa.me/'.config('company.whatsapp'); @endphp
@section('hero')
<link rel="stylesheet" href="{{ asset('css/landing.css') }}?v={{ filemtime(public_path('css/landing.css')) }}">
@php $today = rescue(fn () => \App\Models\Booking::whereDate('date', today())->get(), collect(), false); @endphp
<header class="hero" @if (file_exists(public_path('img/bengkel.jpg'))) style="--photo:linear-gradient(90deg,#0d1730f2,#0d173099),url('/img/bengkel.jpg')" @endif>
    <div class="wrap">
        <div>
            <p class="eyebrow">Bengkel mobil di Bali</p>
            <h1>Perawatan mobil yang jelas biayanya, rapi pengerjaannya.</h1>
            <p>Ambil nomor antrean dari rumah, pantau status perbaikan, dan terima nota rinci setelah selesai.</p>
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
<section id="layanan">
    <h2>Layanan kami</h2>
    <div class="grid">
        @foreach ([
            'Servis berkala' => 'Ganti oli dan filter, cek rem, aki, serta cairan.',
            'Mesin dan tune up' => 'Mesin pincang, bocor, panas berlebih, atau sulit hidup.',
            'AC dan kelistrikan' => 'AC kurang dingin, aki, starter, dan lampu.',
            'Suku cadang' => 'Oli, filter, kampas rem, busi, ban, dan aki.',
        ] as $title => $text)
        <div class="box"><h3>{{ $title }}</h3><span class="mute">{{ $text }}</span></div>
        @endforeach
    </div>
</section>
<section id="alur">
    <h2>Alur servis</h2>
    <ol class="grid steps">
        <li class="box"><b>Ceritakan keluhan</b><br><span class="mute">Datang langsung atau kirim pesan dulu.</span></li>
        <li class="box"><b>Pengecekan</b><br><span class="mute">Mekanik memeriksa dan memperkirakan biaya.</span></li>
        <li class="box"><b>Pengerjaan</b><br><span class="mute">Dikerjakan setelah Anda setuju.</span></li>
        <li class="box"><b>Nota dan serah terima</b><br><span class="mute">Cek hasilnya, lalu bayar sesuai nota.</span></li>
    </ol>
</section>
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
<section id="tips">
    <h2>Tips perawatan mobil</h2>
    <p class="mute">Bacaan singkat supaya mobil tetap sehat di antara jadwal servis.</p>
    <div class="grid">
        @foreach (config('articles') as $slug => $article)
        <a class="box tip" href="{{ route('article', $slug) }}"><span>{{ sprintf('%02d', $loop->iteration) }}</span><h3>{{ $article['title'] }}</h3><p class="mute">{{ $article['intro'] }}</p><b>Baca selengkapnya →</b></a>
        @endforeach
    </div>
</section>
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
<section id="faq">
    <h2>Pertanyaan yang sering diajukan</h2>
    <details class="box"><summary>Apakah harus booking dulu?</summary><p>Booking online memberi Anda nomor antrean untuk tanggal yang dipilih.</p></details>
    <details class="box"><summary>Bagaimana tahu mobil sudah selesai?</summary><p>Masukkan kode booking di halaman Cek status.</p></details>
    <details class="box"><summary>Berapa biayanya?</summary><p>Tergantung kerusakan dan suku cadang. Biaya dijelaskan sebelum dikerjakan.</p></details>
</section>
<section id="kontak">
    <div class="box">
        <h2>Ada keluhan pada mobil Anda?</h2>
        <p class="mute">Kirim jenis mobil dan keluhannya, kami bantu arahkan.</p>
        <a class="btn" href="{{ $wa }}">Chat WhatsApp</a>
    </div>
</section>
<section id="mitra">
    <h2>Partner kami</h2>
    <div class="grid">
        @php $logos = preg_grep('/\.(png|jpe?g|webp)$/i', glob(public_path('img/partners/*'))); @endphp
        @if ($logos)
            @foreach ($logos as $logo)<div class="box partner"><img src="{{ asset('img/partners/'.basename($logo)) }}" alt="{{ pathinfo($logo, PATHINFO_FILENAME) }}"></div>@endforeach
        @else
            @foreach (config('showcase.partners') as $partner)<div class="box partner">{{ $partner }}</div>@endforeach
        @endif
    </div>
</section>
@endsection
@section('footer')
<a class="wa" href="{{ $wa }}" aria-label="Chat WhatsApp">Chat WA</a>
<script src="{{ asset('js/landing.js') }}?v={{ filemtime(public_path('js/landing.js')) }}"></script>
@endsection
