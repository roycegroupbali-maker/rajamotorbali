<footer class="foot noprint">
    <div class="wrap">
        <div>
            <img src="{{ asset('img/logo.png') }}" alt="{{ config('company.name') }}">
            <p>{{ config('company.tagline') }}. Antrean online, estimasi sebelum dikerjakan, dan nota rinci.</p>
        </div>
        <div>
            <h3>Menu</h3>
            <a href="/layanan">Layanan</a>
            <a href="/portofolio">Portofolio</a>
            <a href="{{ route('booking') }}">Booking antrean</a>
            <a href="{{ route('status') }}">Cek status perbaikan</a>
            <a href="/lokasi">Lokasi</a>
        </div>
        <div>
            <h3>Kontak</h3>
            <p>{{ config('company.address') }}</p>
            <a href="tel:{{ preg_replace('/[^0-9+]/', '', config('company.phone')) }}">{{ config('company.phone') }}</a>
            <a href="https://wa.me/{{ config('company.whatsapp') }}">Chat WhatsApp</a>
        </div>
        <div>
            <h3>Jam buka</h3>
            <p>{{ config('company.hours') }}</p>
        </div>
    </div>
    <div class="copy">
        © {{ date('Y') }} {{ config('company.name') }}. Semua hak dilindungi.
        · <a href="{{ auth()->check() ? route('dashboard') : route('login') }}" style="display:inline;color:inherit;opacity:.6">{{ auth()->check() ? 'Panel admin' : 'Login admin' }}</a>
        <div>Powered by <a href="https://skynusa-tech.com/" target="_blank" rel="noopener" style="display:inline;color:inherit;font-weight:700;text-decoration:underline">Skynusa Tech</a></div>
    </div>
</footer>
