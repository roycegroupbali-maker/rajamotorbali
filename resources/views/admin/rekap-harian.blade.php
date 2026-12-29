@extends('layout')
@section('content')
@include('admin.rekap-style')
@php
    $n = fn ($v) => $v ? number_format($v, 0, ',', '.') : '';
    $rp = fn ($v) => 'Rp '.number_format($v, 0, ',', '.');
    $blocks = [
        'toko' => ['Penjualan toko', $sales, \App\Http\Controllers\RekapController::SALES],
        'keluar' => ['Pengeluaran', $spend, \App\Http\Controllers\RekapController::SPEND],
        'bengkel' => ['Bengkel (barang dari bengkel lain)', $workshop, ['amount' => 'Harga']],
        'potong' => ['Potongan jasa harian', $cut, ['jasa' => 'Potongan']],
    ];
@endphp
<h1>Laporan harian {{ $date->format('d/m/Y') }}</h1>
<div class="tabs noprint"><a class="on" href="{{ route('rekap.daily') }}">Harian</a><a href="{{ route('rekap.monthly', ['bulan' => $date->format('Y-m')]) }}">Rekap bulanan</a></div>
<form class="box grid noprint">
    <label>Pilih tanggal <input type="date" name="tanggal" value="{{ $date->toDateString() }}" onchange="this.form.submit()"></label>
</form>

@foreach ($blocks as $section => [$title, $list, $columns])
<h2 class="sec">{{ $title }}</h2>
<div class="xl"><table>
    <tr>
        <th>{{ $section === 'toko' ? 'Nama barang' : 'Keterangan' }}</th>
        @if (in_array($section, ['toko', 'bengkel']))<th>Jml</th>@endif
        @if ($section === 'bengkel')<th>Nama bengkel</th>@endif
        @foreach ($columns as $label)<th>{{ $label }}</th>@endforeach
        <th class="noprint"></th>
    </tr>
    @forelse ($list as $row)
    <tr>
        <td>{{ $row->name }}@if (! $row->id) <small>(Nota {{ $row->number }})</small>@endif</td>
        @if (in_array($section, ['toko', 'bengkel']))<td class="r">{{ $row->qty }}</td>@endif
        @if ($section === 'bengkel')<td>{{ $row->shop }}</td>@endif
        @foreach ($columns as $column => $label)<td class="r">{{ $n($row->$column) }}</td>@endforeach
        <td class="noprint">@if ($row->id)<form method="post" action="{{ route('rekap.destroy', $row->id) }}" onsubmit="return confirm('Hapus baris ini?')">@csrf @method('delete')<button class="del">Hapus</button></form>@endif</td>
    </tr>
    @empty
    <tr><td colspan="10">Belum ada data.</td></tr>
    @endforelse
    <tr class="total">
        <td colspan="{{ 1 + (in_array($section, ['toko', 'bengkel']) ? 1 : 0) + ($section === 'bengkel' ? 1 : 0) }}">JUMLAH</td>
        @foreach ($columns as $column => $label)<td class="r">{{ $rp($list->sum($column)) }}</td>@endforeach
        <td class="noprint"></td>
    </tr>
</table></div>
<form method="post" action="{{ route('rekap.store') }}" class="box grid noprint">
    @csrf
    <input type="hidden" name="date" value="{{ $date->toDateString() }}"><input type="hidden" name="section" value="{{ $section }}">
    <label>{{ $section === 'toko' ? 'Nama barang' : 'Keterangan' }} <input name="name" required></label>
    @if (in_array($section, ['toko', 'bengkel']))<label>Jml <input type="number" name="qty" min="1"></label>@endif
    @if ($section === 'bengkel')<label>Nama bengkel <input name="shop"></label>@endif
    @foreach ($columns as $column => $label)<label>{{ $label }} (Rp) <input type="number" name="{{ $column }}" min="0"></label>@endforeach
    <div><button>Tambah</button></div>
</form>
@endforeach

<h2 class="sec">Ringkasan hari ini</h2>
<div class="xl"><table>
    <tr><th></th>@foreach (\App\Http\Controllers\RekapController::SALES as $label)<th>{{ $label }}</th>@endforeach</tr>
    <tr><td>Jumlah</td>@foreach ($sum['sales'] as $value)<td class="r">{{ $rp($value) }}</td>@endforeach</tr>
    <tr><td>Potongan / masuk bank</td><td class="r">{{ $rp($sum['cut']) }}</td>@foreach ($sum['share'] as $column => $value)<td class="r">{{ $rp($value) }} <small>({{ \App\Http\Controllers\RekapController::RATES[$column] }}%)</small></td>@endforeach</tr>
    <tr class="total"><td>TOTAL</td><td class="r">{{ $rp($sum['sales']['jasa'] - $sum['cut']) }}</td>@foreach ($sum['share'] as $column => $value)<td class="r">{{ $rp($sum['sales'][$column] - $value) }}</td>@endforeach</tr>
</table></div>
<div class="xl"><table>
    <tr><td>Pemasukan uang bank</td><td class="r">{{ $rp(array_sum($sum['share'])) }}</td></tr>
    <tr><td>Pengeluaran uang bank</td><td class="r">{{ $rp($sum['spend']['bank']) }}</td></tr>
    <tr class="total"><td>UANG BANK</td><td class="r">{{ $rp($sum['bank']) }}</td></tr>
</table></div>
@endsection
