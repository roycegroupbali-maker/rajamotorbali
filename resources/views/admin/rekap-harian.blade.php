@extends('layout')
@section('content')
@include('admin.rekap-style')
@php
    $n = fn ($v) => $v ? number_format($v, 0, ',', '.') : '';
    $rp = fn ($v) => 'Rp '.number_format($v, 0, ',', '.');
@endphp
<h1>Laporan harian {{ $date->format('d/m/Y') }}</h1>
<div class="tabs noprint"><a class="on" href="{{ route('rekap.daily') }}">Harian</a><a href="{{ route('rekap.monthly', ['bulan' => $date->format('Y-m')]) }}">Rekap bulanan</a></div>
<form class="box grid noprint">
    <label>Pilih tanggal <input type="date" name="tanggal" value="{{ $date->toDateString() }}" onchange="this.form.submit()"></label>
</form>

@php $columns = \App\Http\Controllers\RekapController::SALES; $sources = \App\Http\Controllers\RekapController::SOURCES; @endphp
<h2 class="sec">Penjualan toko</h2>
<div class="xl"><table>
    <tr><th>Nama barang</th><th>Jml</th>@foreach ($columns as $label)<th>{{ $label }}</th>@endforeach<th class="noprint"></th></tr>
    @forelse ($sales as $row)
    <tr><td>{{ $row->name }}@if (! $row->id) <small>(Nota {{ $row->number }})</small>@endif</td><td class="r">{{ $row->qty }}</td>
        @foreach ($columns as $column => $label)<td class="r">{{ $n($row->$column) }}</td>@endforeach
        <td class="noprint">@if ($row->id)<form method="post" action="{{ route('rekap.destroy', $row->id) }}" onsubmit="return confirm('Hapus baris ini?')">@csrf @method('delete')<button class="del">Hapus</button></form>@endif</td></tr>
    @empty
    <tr><td colspan="8">Belum ada data.</td></tr>
    @endforelse
    <tr class="total"><td colspan="2">JUMLAH</td>@foreach ($columns as $column => $label)<td class="r">{{ $rp($sales->sum($column)) }}</td>@endforeach<td class="noprint"></td></tr>
</table></div>
<form method="post" action="{{ route('rekap.store') }}" class="box grid noprint">
    @csrf
    <input type="hidden" name="date" value="{{ $date->toDateString() }}"><input type="hidden" name="section" value="toko">
    <label>Nama barang <input name="name" required></label>
    <label>Jml <input type="number" name="qty" min="1"></label>
    @foreach ($columns as $column => $label)<label>{{ $label }} (Rp) <input type="number" name="{{ $column }}" min="0"></label>@endforeach
    <div><button>Tambah</button></div>
</form>

@foreach (['keluar' => ['Pengeluaran', $spend], 'reseller' => ['Bayar reseller', $resellers]] as $section => [$title, $list])
<h2 class="sec">{{ $title }}</h2>
<div class="xl"><table>
    <tr><th>{{ $section === 'reseller' ? 'Barang' : 'Keterangan' }}</th>@if ($section === 'reseller')<th>Jml</th><th>Reseller</th>@endif<th>Dipotong dari</th><th>Biaya</th><th class="noprint"></th></tr>
    @forelse ($list as $row)
    <tr><td>{{ $row->name }}</td>@if ($section === 'reseller')<td class="r">{{ $row->qty }}</td><td>{{ $row->shop }}</td>@endif
        <td>{{ $sources[$row->source] }}</td><td class="r">{{ $rp($row->amount) }}</td>
        <td class="noprint"><form method="post" action="{{ route('rekap.destroy', $row->id) }}" onsubmit="return confirm('Hapus baris ini?')">@csrf @method('delete')<button class="del">Hapus</button></form></td></tr>
    @empty
    <tr><td colspan="6">Belum ada data.</td></tr>
    @endforelse
    <tr class="total"><td colspan="{{ $section === 'reseller' ? 4 : 2 }}">JUMLAH</td><td class="r">{{ $rp($list->sum('amount')) }}</td><td class="noprint"></td></tr>
</table></div>
<form method="post" action="{{ route('rekap.store') }}" class="box grid noprint">
    @csrf
    <input type="hidden" name="date" value="{{ $date->toDateString() }}"><input type="hidden" name="section" value="{{ $section }}">
    @if ($section === 'reseller')
    <label>Cari barang <input type="search" id="cari-barang" placeholder="Ketik nama barang / reseller" autocomplete="off"></label>
    <label>Barang dari stok <select name="product_id" id="pilih-barang" required><option value="">Pilih barang</option>@foreach ($products as $p)<option value="{{ $p->id }}" data-reseller="{{ $p->supplier }}" @selected(old('product_id') == $p->id)>{{ $p->name }}{{ $p->supplier ? ' - '.$p->supplier : '' }}</option>@endforeach</select></label>
    <label>Reseller <input name="shop" id="reseller" list="daftar-reseller" value="{{ old('shop') }}" maxlength="150" placeholder="Cari / ketik nama reseller" autocomplete="off"></label>
    <datalist id="daftar-reseller">@foreach ($shops as $shop)<option value="{{ $shop }}"></option>@endforeach</datalist>
    <label>Jml <input type="number" name="qty" min="1" value="1" required></label>
    <label>Biaya (Rp) <input type="number" name="amount" min="1" placeholder="Kosong = harga beli x jml"></label>
    @else
    <label>Keterangan pengeluaran <input name="name" required></label>
    <label>Biaya (Rp) <input type="number" name="amount" min="1" required></label>
    @endif
    <label>Dipotong dari <select name="source" required><option value="">Pilih</option>@foreach ($sources as $key => $label)<option value="{{ $key }}">{{ $label }}</option>@endforeach</select></label>
    <div><button>Tambah</button></div>
</form>
@endforeach

<h2 class="sec">Laba bersih hari ini</h2>
@include('admin.rekap-laba', ['s' => $sum])
<script>
(() => {
    const search = document.getElementById('cari-barang');
    const select = document.getElementById('pilih-barang');
    const reseller = document.getElementById('reseller');
    const options = [...select.options].slice(1);

    search.addEventListener('input', () => {
        const words = search.value.toLowerCase().split(/\s+/).filter(Boolean);
        const found = options.filter((o) => words.every((w) => o.text.toLowerCase().includes(w)));
        const placeholder = select.options[0];
        placeholder.text = found.length ? 'Pilih barang' : 'Tidak ditemukan';
        select.replaceChildren(placeholder, ...found);
        select.value = words.length && found.length ? found[0].value : '';
        fillReseller();
    });
    // Enter di kotak cari jangan langsung menyimpan.
    search.addEventListener('keydown', (e) => { if (e.key === 'Enter') e.preventDefault(); });

    function fillReseller() {
        reseller.value = select.selectedOptions[0]?.dataset.reseller ?? '';
    }
    select.addEventListener('change', fillReseller);
})();
</script>
@endsection
