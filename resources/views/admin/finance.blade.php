@extends('layout')
@section('content')
<h1>Laporan keuangan</h1>
<p><b>{{ $period['label'] }}</b> · Margin laba bersih {{ $margin }}%</p>
@include('admin.period')
@include('admin.export', ['route' => 'finance.export'])
@foreach (['Laporan laba rugi' => $income, 'Arus kas' => $flow, 'Posisi aset saat ini' => $assets] as $title => $lines)
<div class="box"><h3>{{ $title }}</h3><table>
    @foreach ($lines as $label => $value)
    <tr @class(['total' => preg_match('/^(Laba|Total|Saldo akhir)/', $label)])><td>{{ $label }}</td><td class="r">{{ $value < 0 ? '-' : '' }}Rp {{ number_format(abs($value), 0, ',', '.') }}</td></tr>
    @endforeach
</table></div>
@endforeach
<p class="mute">Ringkasan internal. Utang, piutang, modal, dan penyusutan belum dicatat, jadi ini bukan neraca lengkap.</p>
@endsection
