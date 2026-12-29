@extends('layout')
@section('content')
@php $rp = fn ($v) => 'Rp '.number_format($v, 0, ',', '.'); @endphp
<h1>Penjualan per kategori</h1>
<p><b>{{ $period['label'] }}</b></p>
@include('admin.period')
<form class="box grid">
    @foreach (request()->except(['q', 'kategori']) as $key => $value)<input type="hidden" name="{{ $key }}" value="{{ $value }}">@endforeach
    <label>Cari nama atau kode <input name="q" value="{{ $q }}" placeholder="contoh: oli"></label>
    <label>Kategori <select name="kategori"><option value="">Semua</option>@foreach (\App\Models\Product::CATEGORIES as $c)<option @selected($c === $category)>{{ $c }}</option>@endforeach</select></label>
    <div><button>Cari</button></div>
</form>
<h3>Ringkasan kategori</h3>
<div class="scroll"><table>
    <tr><th>Kategori</th><th class="r">Pembelian</th><th class="r">Pemasukan</th><th class="r">Laba kotor</th></tr>
    @foreach ($groups as $name => $list)
    <tr><td>{{ $name }}</td><td class="r">{{ $rp($list->sum('bought')) }}</td><td class="r">{{ $rp($list->sum('sales')) }}</td><td class="r">{{ $rp($list->sum('profit')) }}</td></tr>
    @endforeach
    <tr class="total"><td>Total</td><td class="r">{{ $rp($rows->sum('bought')) }}</td><td class="r">{{ $rp($rows->sum('sales')) }}</td><td class="r">{{ $rp($rows->sum('profit')) }}</td></tr>
</table></div>
<h3>Rincian barang</h3>
<div class="scroll"><table>
    <tr><th>Barang</th><th>Kategori</th><th class="r">Dibeli</th><th class="r">Pembelian</th><th class="r">Terjual</th><th class="r">Pemasukan</th><th class="r">Stok</th></tr>
    @forelse ($rows as $row)
    <tr><td>{{ $row['name'] }}</td><td>{{ $row['category'] }}</td><td class="r">{{ $row['bought_qty'] }}</td><td class="r">{{ $rp($row['bought']) }}</td><td class="r">{{ $row['sold_qty'] }}</td><td class="r">{{ $rp($row['sales']) }}</td><td class="r">{{ $row['stock'] }}</td></tr>
    @empty
    <tr><td colspan="7">Tidak ada barang yang cocok.</td></tr>
    @endforelse
</table></div>
@endsection
