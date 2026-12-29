@extends('layout')
@section('content')
<h1>Antrean perbaikan</h1>
<style>
.hapus{margin-top:12px}.hapus summary{display:inline-block;cursor:pointer;background:#c62828;color:#fff;font-weight:700;padding:9px 16px;border-radius:8px}
.hapus form{margin-top:10px;padding:12px;border:1px solid #c62828;border-radius:8px}.hapus label{display:block;margin-bottom:10px}.hapus input{display:block;max-width:280px;width:100%}.hapus button{background:#c62828;color:#fff}
.tabs{display:flex;flex-wrap:wrap;gap:8px;margin-bottom:14px}.tabs a{padding:9px 16px;border:1px solid #c9d1de;border-radius:8px;background:#fff;color:#1b2130;text-decoration:none;font-weight:700}.tabs a.on{background:#1b2130;color:#fff}
</style>
<form class="box grid"><label>Cari nama, plat DK, telepon, atau kode <input name="q" value="{{ $q }}"></label><div><button>Cari</button></div></form>
@if ($q !== '')<p><b>{{ $bookings->count() }} hasil</b> untuk “{{ $q }}” · <a href="{{ route('bookings.index') }}">Kembali ke antrean hari ini</a></p>@endif
<form class="box"><label>Tanggal <input type="date" name="date" value="{{ $date }}" onchange="this.form.submit()"></label></form>
<p><a class="btn ghost" href="{{ route('bookings.export', ['periode' => 'bulan', 'bulan' => substr($date, 0, 7), 'format' => 'xlsx']) }}">Export Excel (sebulan)</a>
    <a class="btn ghost" target="_blank" href="{{ route('bookings.export', ['periode' => 'bulan', 'bulan' => substr($date, 0, 7)]) }}">Export PDF (sebulan)</a></p>
<div class="tabs">
    @foreach ($tabs as $key => [$label])
    <a @class(['on' => $key === $tab || ($q !== '' && $key === 'semua')]) href="{{ route('bookings.index', ['date' => $date, 'tab' => $key]) }}">{{ $label }} ({{ $counts[$key] }})</a>
    @endforeach
</div>
@forelse ($bookings as $booking)
<div class="box card">
    <h3>Antrean {{ $booking->queue }}: {{ $booking->name }} <span class="badge {{ $booking->status }}">{{ \App\Models\Booking::STATUSES[$booking->status] }}</span></h3>
    <p>{{ $booking->motor }}, {{ $booking->plate }}. Kode {{ $booking->code }}<br>{{ $booking->date->format('d/m/Y') }} · {{ $booking->complaint }}@if ($q === '' && $booking->date->toDateString() < $date) <span class="badge dicek">Lanjutan dari {{ $booking->date->format('d/m') }}</span>@endif</p>
    <form method="post" action="{{ route('bookings.update', $booking) }}" class="grid">
        @csrf @method('put')
        <label>Status <select name="status">@foreach (\App\Models\Booking::STATUSES as $value => $label)<option value="{{ $value }}" @selected($value === $booking->status)>{{ $label }}</option>@endforeach</select></label>
        <label>Estimasi waktu <input name="estimate" value="{{ $booking->estimate }}" placeholder="contoh: 2 jam"></label>
        <label>Catatan untuk pelanggan <input name="note" value="{{ $booking->note }}"></label>
        <div><button>Simpan status</button>
            <a class="btn ghost" href="{{ route('invoices.create', ['customer' => $booking->name, 'plate' => $booking->plate]) }}">Buat nota</a>
            <a class="btn ghost" target="_blank" href="https://wa.me/{{ preg_replace('/^0/', '62', preg_replace('/\D/', '', $booking->phone)) }}?text={{ rawurlencode("Halo {$booking->name}, status mobil {$booking->plate}: ".\App\Models\Booking::STATUSES[$booking->status].($booking->estimate ? ". Estimasi: {$booking->estimate}" : '')) }}">Kabari via WA</a></div>
    </form>
    <details class="hapus">
        <summary>Hapus antrean</summary>
        <form method="post" action="{{ route('bookings.destroy', $booking) }}">
            @csrf @method('delete')
            <p>Hapus antrean {{ $booking->queue }} ({{ $booking->name }}, {{ $booking->plate }}) secara permanen?</p>
            <label>Masukkan kata sandi Anda <input type="password" name="password" autocomplete="current-password" required></label>
            <button>Ya, hapus permanen</button>
        </form>
    </details>
</div>
@empty
<div class="box">Tidak ada antrean di bagian ini.</div>
@endforelse
@endsection
