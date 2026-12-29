@extends('layout')
@section('content')
<h1>Nota</h1>
<p><a class="btn" href="{{ route('invoices.create') }}">Buat nota</a></p>
@include('admin.period', ['extra' => new \Illuminate\Support\HtmlString('<label>Urutkan <select name="urut">'.collect(['baru' => 'Terbaru', 'lama' => 'Terlama', 'besar' => 'Total terbesar', 'kecil' => 'Total terkecil'])->map(fn ($t, $k) => '<option value="'.$k.'"'.(request('urut') === $k ? ' selected' : '').'>'.$t.'</option>')->implode('').'</select></label>')])
@include('admin.export', ['route' => 'invoices.export'])
<p><b>{{ $period['label'] }}</b>, total nota sah Rp {{ number_format($total, 0, ',', '.') }}</p>
<div class="scroll"><table>
    <tr><th>Nomor</th><th>Tanggal</th><th>Pelanggan</th><th class="r">Total</th><th></th></tr>
    @forelse ($invoices as $invoice)
    <tr>
        <td><a href="{{ route('invoices.show', $invoice) }}">{{ $invoice->number }}</a></td>
        <td>{{ $invoice->date->format('d/m/Y') }}</td><td>{{ $invoice->customer ?: '-' }}</td>
        <td class="r">{{ number_format($invoice->total, 0, ',', '.') }}</td>
        <td class="low">{{ $invoice->cancelled_at ? 'Batal' : '' }}</td>
    </tr>
    @empty
    <tr><td colspan="5">Tidak ada nota di periode ini.</td></tr>
    @endforelse
</table></div>
{{ $invoices->links('pagination::simple-bootstrap-5') }}
@endsection
