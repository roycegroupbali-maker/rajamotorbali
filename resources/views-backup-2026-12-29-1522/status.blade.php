@extends('layout')
@section('content')
<h1>Cek status perbaikan</h1>
<form class="box"><label>Kode booking <input name="code" value="{{ $code }}" required></label><p><button>Cek status</button></p></form>
@if ($booking)
<div class="box card red">
    <p>Kode booking <b>{{ $booking->code }}</b></p>
    <div class="num">Antrean {{ $booking->queue }}</div>
    <p>{{ $booking->date->format('d/m/Y') }}, {{ $booking->motor }} ({{ $booking->plate }})</p>
    <p><span class="badge {{ $booking->status }}">{{ \App\Models\Booking::STATUSES[$booking->status] }}</span></p>
    @if ($booking->status !== 'batal')
        @php $steps = ['menunggu' => 'Antrean', 'dicek' => 'Pengecekan', 'dikerjakan' => 'Pengerjaan', 'selesai' => 'Selesai', 'diambil' => 'Diambil']; $now = array_search($booking->status, array_keys($steps)); @endphp
        <ol class="track">
            @foreach (array_values($steps) as $i => $label)
                <li @class(['done' => $i <= $now, 'passed' => $i < $now]) @if ($i === $now) aria-current="step" @endif><span>{{ $i < $now ? '✓' : $i + 1 }}</span>{{ $label }}</li>
            @endforeach
        </ol>
        @if (in_array($booking->status, ['menunggu', 'dicek', 'dikerjakan']))
            <p><b>Estimasi waktu:</b> {{ $booking->estimate ?: 'Belum ditentukan bengkel' }}</p>
            @if ($booking->status === 'menunggu')<p>Antrean di depan Anda: <b>{{ $ahead }} mobil</b></p>@endif
        @endif
    @endif
    @if ($booking->note)<p>Catatan bengkel: {{ $booking->note }}</p>@endif
</div>
@elseif ($code)
<div class="msg err">Kode tidak ditemukan. Periksa lagi kodenya.</div>
@endif
@endsection
