@extends('layout')
@section('content')
@include('admin.rekap-style')
@php
    $n = fn ($v) => $v ? number_format($v, 0, ',', '.') : '';
    $rp = fn ($v) => 'Rp '.number_format($v, 0, ',', '.');
    $in = array_sum($total['sales']);
    $out = array_sum($total['spend']);
    $sources = \App\Http\Controllers\RekapController::SOURCES;
@endphp
<h1>Report bengkel bulan {{ \Illuminate\Support\Carbon::parse($month.'-01')->locale('id')->translatedFormat('F Y') }}</h1>
<div class="tabs noprint"><a href="{{ route('rekap.daily') }}">Harian</a><a class="on" href="{{ route('rekap.monthly') }}">Rekap bulanan</a></div>
<form class="box grid noprint">
    <label>Bulan @include('admin.month-select', ['value' => $month])</label>
    <div><button>Tampilkan</button> <a class="btn" href="{{ route('rekap.export', ['bulan' => $month, 'format' => 'xlsx']) }}">Unduh Excel</a></div>
</form>
<div class="xl"><table>
    <tr><th rowspan="2">Tgl</th><th colspan="{{ count($total['sales']) + 1 }}">Pendapatan</th><th rowspan="2">Potongan persen</th><th colspan="{{ count($sources) + 1 }}">Pengeluaran</th><th rowspan="2">Laba bersih</th></tr>
    <tr>@foreach (\App\Http\Controllers\RekapController::SALES as $label)<th>{{ $label }}</th>@endforeach<th>Total</th>@foreach ($sources as $label)<th>{{ $label }}</th>@endforeach<th>Total</th></tr>
    @foreach ($days as $day => $s)
    <tr><td><a href="{{ route('rekap.daily', ['tanggal' => $s['iso']]) }}">{{ substr($day, 0, 2) }}</a></td>
        @foreach ($s['sales'] as $v)<td class="r">{{ $n($v) }}</td>@endforeach
        <td class="r"><b>{{ $n(array_sum($s['sales'])) }}</b></td>
        <td class="r">{{ $n(array_sum($s['share'])) }}</td>
        @foreach ($s['spend'] as $v)<td class="r">{{ $n($v) }}</td>@endforeach
        <td class="r"><b>{{ $n(array_sum($s['spend'])) }}</b></td>
        <td class="r"><b>{{ $n($s['net']) }}</b></td></tr>
    @endforeach
    <tr class="total"><td>JUMLAH</td>
        @foreach ($total['sales'] as $v)<td class="r">{{ $rp($v) }}</td>@endforeach
        <td class="r">{{ $rp($in) }}</td>
        <td class="r">{{ $rp(array_sum($total['share'])) }}</td>
        @foreach ($total['spend'] as $v)<td class="r">{{ $rp($v) }}</td>@endforeach
        <td class="r">{{ $rp($out) }}</td>
        <td class="r">{{ $rp($total['net']) }}</td></tr>
</table></div>
<p><small>Laba bersih = total pendapatan − potongan persen − total pengeluaran.</small></p>

<h2 class="sec">Total laba bersih bulan ini</h2>
@include('admin.rekap-laba', ['s' => $total, 'wages' => $salaries])

<div class="xl"><table>
    <tr><td>Penghasilan (jumlah kotor)</td><td class="r">{{ $rp($in) }}</td></tr>
    <tr><td>Total pengeluaran</td><td class="r">{{ $rp($out) }}</td></tr>
    <tr><td>Gaji karyawan</td><td class="r">{{ $rp($salaries->sum('amount')) }}</td></tr>
    <tr class="total"><td>SISA UANG (pendapatan − pengeluaran − gaji)</td><td class="r">{{ $rp($in - $out - $salaries->sum('amount')) }}</td></tr>
</table></div>

<h2 class="sec">Gaji karyawan <small>(otomatis dari menu <a href="{{ route('payroll.index', ['bulan' => $month]) }}">Gaji karyawan</a>)</small></h2>
<div class="xl"><table>
    <tr><th>Nama</th><th>Diambil dari</th><th>Jumlah</th></tr>
    @foreach ($salaries as $s)<tr><td>{{ $s['name'] }}</td><td>{{ $sources[$s['source']] ?? 'Belum dipilih' }}</td><td class="r">{{ $rp($s['amount']) }}</td></tr>@endforeach
    <tr class="total"><td colspan="2">JUMLAH</td><td class="r">{{ $rp($salaries->sum('amount')) }}</td></tr>
</table></div>

<h2 class="sec">Pembayaran reseller</h2>
<div class="xl"><table>
    <tr><th>Tanggal</th><th>Barang</th><th>Jml</th><th>Reseller</th><th>Dipotong dari</th><th>Biaya</th></tr>
    @foreach ($resellers as $row)<tr><td>{{ $row->date->format('d/m/Y') }}</td><td>{{ $row->name }}</td><td class="r">{{ $row->qty }}</td><td>{{ $row->shop }}</td><td>{{ $sources[$row->source] }}</td><td class="r">{{ $rp($row->amount) }}</td></tr>@endforeach
    <tr class="total"><td colspan="5">JUMLAH</td><td class="r">{{ $rp($resellers->sum('amount')) }}</td></tr>
</table></div>

@foreach (\App\Http\Controllers\RekapController::NOTES as $key => $title)
<h2 class="sec">{{ $title }}</h2>
<div class="xl"><table>
    <tr><th>Tanggal</th><th>Keterangan</th><th>Jumlah</th><th class="noprint"></th></tr>
    @foreach ($notes[$key] ?? [] as $row)
    <tr><td>{{ $row->date->format('d/m/Y') }}</td><td>{{ $row->name }}</td><td class="r">{{ $rp($row->amount) }}</td>
        <td class="noprint"><form method="post" action="{{ route('rekap.destroy', $row->id) }}" onsubmit="return confirm('Hapus baris ini?')">@csrf @method('delete')<button class="del">Hapus</button></form></td></tr>
    @endforeach
    <tr class="total"><td colspan="2">JUMLAH</td><td class="r">{{ $rp(collect($notes[$key] ?? [])->sum('amount')) }}</td><td class="noprint"></td></tr>
</table></div>
@endforeach
<h2 class="sec noprint">Tambah catatan bulanan</h2>
<form method="post" action="{{ route('rekap.store') }}" class="box grid noprint">
    @csrf
    <label>Jenis <select name="section">@foreach (\App\Http\Controllers\RekapController::NOTES as $key => $title)<option value="{{ $key }}">{{ $title }}</option>@endforeach</select></label>
    <label>Tanggal <input type="date" name="date" value="{{ $month === now()->format('Y-m') ? today()->toDateString() : $month.'-01' }}" required></label>
    <label>Keterangan <input name="name" required></label>
    <label>Jumlah (Rp) <input type="number" name="amount" min="1" required></label>
    <div><button>Tambah</button></div>
</form>
<p><small>Catatan bulanan ini hanya rekap dan tidak memotong kas lagi. Uang yang benar-benar keluar diisi di Pengeluaran harian.</small></p>
@endsection
