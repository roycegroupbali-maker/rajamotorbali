@extends('layout')
@section('content')
<h1>Cek status perbaikan</h1>
<form class="box"><label>Kode booking atau plat nomor (DK) <input name="code" value="{{ $code }}" required></label><p><button>Cek status</button></p></form>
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
    <p><a class="btn ghost" target="_blank" href="https://wa.me/{{ config('company.whatsapp') }}?text={{ rawurlencode('STATUS '.$booking->code) }}">Cek status lewat WhatsApp</a></p>
</div>
@elseif ($history->isNotEmpty())
<div class="box">
    <h3>{{ $code }} · {{ $history->count() }} kali booking servis</h3>
    <div class="scroll"><table>
        <tr><th>Tanggal</th><th>Mobil</th><th>Status</th><th>Estimasi</th></tr>
        @foreach ($history->take(10) as $row)
        <tr><td>{{ $row->date->format('d/m/Y') }}</td><td>{{ $row->motor }}</td><td>{{ \App\Models\Booking::STATUSES[$row->status] }}</td><td>{{ $row->estimate ?: '-' }}</td></tr>
        @endforeach
    </table></div>
</div>
@elseif ($code)
<div class="msg err">Data tidak ditemukan. Periksa lagi kode atau plat nomornya.</div>
@endif
@endsection
