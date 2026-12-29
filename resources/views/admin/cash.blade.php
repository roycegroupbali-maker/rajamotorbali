@extends('layout')
@php $rp = fn ($n) => ($n < 0 ? '-' : '').'Rp '.number_format(abs($n), 0, ',', '.'); $max = max(1, $daily->flatten()->max()); @endphp
@section('content')
<h1>Laporan pembukuan</h1>
<p><b>{{ $period['label'] }}</b></p>
@include('admin.period')
@include('admin.export', ['route' => 'cash.export'])
<div class="grid">
    @foreach (['Saldo awal' => $opening, 'Pemasukan' => $income, 'Pengeluaran' => $expense, 'Saldo akhir' => $closing] as $label => $value)
    <div @class(['box card', 'red' => $label === 'Pengeluaran'])>{{ $label }}<div class="num">{{ $rp($value) }}</div></div>
    @endforeach
</div>
@include('admin.profit', ['p' => $profit, 'title' => 'Laba rugi periode ini'])
@if ($daily->isNotEmpty())
<div class="box noprint"><h3>Arus kas</h3><p class="mute">Biru pemasukan, merah pengeluaran</p>
    <div class="chart">@foreach ($daily as $day => $sum)<div class="day" title="Masuk {{ $rp($sum['masuk']) }}, keluar {{ $rp($sum['keluar']) }}"><i style="height:{{ $sum['masuk'] / $max * 100 }}%"></i><i style="height:{{ $sum['keluar'] / $max * 100 }}%"></i><span>{{ $day }}</span></div>@endforeach</div>
</div>
@endif
<form method="post" action="{{ route('cash.store') }}" class="box grid noprint">
    @csrf
    <label>Tanggal <input type="date" name="date" value="{{ today()->toDateString() }}" required></label>
    <label>Jenis <select name="type"><option value="keluar">Keluar</option><option value="masuk">Masuk</option></select></label>
    <label>Kategori <select name="category"><option value="operasional">Operasional (dihitung laba)</option><option value="stok">Beli barang</option><option value="lain">Modal / pribadi</option></select></label>
    <label>Keterangan <input name="description" required></label>
    <label>Jumlah (Rp) <input type="number" name="amount" min="1" required></label>
    <div><button>Simpan catatan</button></div>
</form>
<div class="scroll"><table>
    <tr><th>Tanggal</th><th>Keterangan</th><th class="r">Masuk</th><th class="r">Keluar</th><th class="r">Saldo</th><th class="noprint"></th></tr>
    @forelse ($entries as $entry)
    <tr>
        <td>{{ $entry->date->format('d/m/Y') }}</td><td>{{ $entry->description }}</td>
        <td class="r in">{{ $entry->type === 'masuk' ? $rp($entry->amount) : '' }}</td>
        <td class="r out">{{ $entry->type === 'keluar' ? $rp($entry->amount) : '' }}</td>
        <td class="r">{{ $rp($entry->balance) }}</td>
        <td class="noprint">@unless ($entry->invoice_id || $entry->daily_row_id)<form method="post" action="{{ route('cash.destroy', $entry) }}" onsubmit="return confirm('Hapus catatan ini?')">@csrf @method('delete')<button class="del">Hapus</button></form>@endunless</td>
    </tr>
    @empty
    <tr><td colspan="6">Belum ada catatan di periode ini.</td></tr>
    @endforelse
</table></div>
@endsection
