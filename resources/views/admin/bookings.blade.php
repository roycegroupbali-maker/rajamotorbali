@extends('layout')
@section('content')
<h1>Antrean perbaikan</h1>
<form class="box grid"><label>Cari nama, plat DK, telepon, atau kode <input name="q" value="{{ $q }}"></label><div><button>Cari</button></div></form>
@if ($q !== '')<p><b>{{ $bookings->count() }} hasil</b> untuk “{{ $q }}” · <a href="{{ route('bookings.index') }}">Kembali ke antrean hari ini</a></p>@endif
<form class="box"><label>Tanggal <input type="date" name="date" value="{{ $date }}" onchange="this.form.submit()"></label></form>
<p><a class="btn ghost" href="{{ route('bookings.export', ['periode' => 'bulan', 'bulan' => substr($date, 0, 7), 'format' => 'xlsx']) }}">Export Excel (sebulan)</a>
    <a class="btn ghost" target="_blank" href="{{ route('bookings.export', ['periode' => 'bulan', 'bulan' => substr($date, 0, 7)]) }}">Export PDF (sebulan)</a></p>
@forelse ($bookings as $booking)
<div class="box card">
    <h3>Antrean {{ $booking->queue }}: {{ $booking->name }} <span class="badge {{ $booking->status }}">{{ \App\Models\Booking::STATUSES[$booking->status] }}</span></h3>
    <p>{{ $booking->motor }}, {{ $booking->plate }}. Kode {{ $booking->code }}<br>{{ $booking->date->format('d/m/Y') }} · {{ $booking->complaint }}</p>
    <form method="post" action="{{ route('bookings.update', $booking) }}" class="grid">
        @csrf @method('put')
        <label>Status <select name="status">@foreach (\App\Models\Booking::STATUSES as $value => $label)<option value="{{ $value }}" @selected($value === $booking->status)>{{ $label }}</option>@endforeach</select></label>
        <label>Estimasi waktu <input name="estimate" value="{{ $booking->estimate }}" placeholder="contoh: 2 jam"></label>
        <label>Catatan untuk pelanggan <input name="note" value="{{ $booking->note }}"></label>
        <div><button>Simpan status</button>
            <a class="btn ghost" href="{{ route('invoices.create', ['customer' => $booking->name, 'plate' => $booking->plate]) }}">Buat nota</a>
            <a class="btn ghost" target="_blank" href="https://wa.me/{{ preg_replace('/^0/', '62', preg_replace('/\D/', '', $booking->phone)) }}?text={{ rawurlencode("Halo {$booking->name}, status mobil {$booking->plate}: ".\App\Models\Booking::STATUSES[$booking->status].($booking->estimate ? ". Estimasi: {$booking->estimate}" : '')) }}">Kabari via WA</a></div>
    </form>
</div>
@empty
<div class="box">Belum ada antrean di tanggal ini.</div>
@endforelse
@endsection
