@extends('layout')
@section('title', $invoice->number)
@section('content')
<div class="box">
    <img src="{{ asset('img/logo.png') }}" alt="{{ config('company.name') }}" style="width:220px;max-width:100%">
    <p>{{ config('company.address') }}<br>{{ config('company.phone') }}</p>
    <p><b>{{ $invoice->number }}</b> @if ($invoice->cancelled_at)<b class="low">DIBATALKAN</b>@endif<br>
        Tanggal: {{ $invoice->date->format('d/m/Y') }}<br>Pelanggan: {{ $invoice->customer ?: '-' }}<br>Plat: {{ $invoice->plate ?: '-' }}<br>Mekanik: {{ $invoice->mechanic ?: '-' }}<br>Pembayaran: {{ $invoice->payment }}</p>
    <table>
        <tr><th>Item</th><th class="r">Jml</th><th class="r">Harga</th><th class="r">Subtotal</th></tr>
        @foreach ($invoice->items as $item)
        <tr><td>{{ $item->name }}</td><td class="r">{{ $item->qty }}</td><td class="r">{{ number_format($item->price, 0, ',', '.') }}</td><td class="r">{{ number_format($item->qty * $item->price, 0, ',', '.') }}</td></tr>
        @endforeach
        <tr><th colspan="3">Total</th><th class="r">Rp {{ number_format($invoice->total, 0, ',', '.') }}</th></tr>
    </table>
    <p>Terima kasih.</p>
</div>
<div class="noprint">
    <button onclick="window.print()">Cetak nota</button>
    @unless ($invoice->cancelled_at)
    <a class="btn ghost" href="{{ route('invoices.edit', $invoice) }}">Edit nota</a>
    @endunless
</div>
<div class="box noprint" style="margin-top:20px">
    <h3>Batalkan atau hapus nota</h3>
    <p class="mute">Stok barang dikembalikan dan pemasukan dihapus dari pembukuan. Hapus tidak bisa diurungkan.</p>
    <form method="post" action="{{ route('invoices.destroy', $invoice) }}">
        @csrf
        <label style="max-width:320px">Password Anda <input type="password" name="password" required autocomplete="current-password"></label>
        <p>
            @unless ($invoice->cancelled_at)<button formaction="{{ route('invoices.cancel', $invoice) }}" onclick="return confirm('Batalkan nota ini?')">Batalkan nota</button>@endunless
            <button class="del" name="_method" value="DELETE" onclick="return confirm('Hapus nota ini permanen?')">Hapus permanen</button>
        </p>
    </form>
</div>
@endsection
