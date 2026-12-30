@extends('layout')
@section('title', $invoice->number)
@section('content')
@php
    $n = fn ($v) => number_format($v, 0, ',', '.');
    $jasa = $invoice->items->filter(fn ($i) => ! $i->product_id && ($i->kind ?? 'jasa') === 'jasa')->map(fn ($i) => [$i->code, $i->name, $i->qty, $i->price, $i->qty * $i->price])->values();
    foreach ($invoice->items->where('service', '>', 0) as $i) { $jasa->push([null, 'Jasa pasang '.$i->name, null, null, $i->service]); }
    if ($invoice->service_fee) { $jasa->push([null, 'Biaya service', null, null, $invoice->service_fee]); }
    $map = fn ($list) => $list->map(fn ($i) => [$i->code, $i->name, $i->qty, $i->price, $i->qty * $i->price])->values();
    $groups = ['JASA PERBAIKAN' => $jasa,
        'PEMAKAIAN SPARE PART' => $map($invoice->items->filter(fn ($i) => $i->product_id || $i->kind === 'part')),
        'LAIN-LAIN' => $map($invoice->items->filter(fn ($i) => ! $i->product_id && $i->kind === 'lain'))];
    $subtotal = $invoice->total - $invoice->tax + $invoice->discount;
@endphp
<style>
.wo{background:#fff;color:#111;padding:24px;border:1px solid #ddd;margin-bottom:20px;font-size:.86rem;overflow-x:auto}
.wo table{width:100%;border-collapse:collapse}.wo th,.wo td{padding:4px 6px;text-align:left;vertical-align:top;color:#111;background:none;border:0}
.wo .frame{border:1px solid #111;margin-bottom:10px}.wo .frame td{border:1px solid #111}
.wo .items th{border-top:1px solid #111;border-bottom:1px solid #111}.wo .r{text-align:right}
.wo header{display:flex;gap:24px;align-items:center;flex-wrap:wrap}.wo header img{width:200px}
.wo .sum{width:auto;margin-left:auto;border-top:1px solid #111}.wo .sign td{text-align:center;padding-top:20px;width:50%}
@media print{.wo{border:0;padding:0;font-size:11px;overflow:visible}}
</style>
<div class="wo">
    <header><img src="{{ asset('img/logo.png') }}" alt="{{ config('company.name') }}">
        <div><h2>{{ config('company.name') }}</h2>{{ config('company.address') }}<br>Telp: {{ config('company.phone') }}</div></header>
    <p class="r"><b>NOTA:</b> {{ $invoice->number }} @if ($invoice->cancelled_at)<b class="low">DIBATALKAN</b>@endif</p>
    <table class="frame"><tr>
        <td>Pemilik: {{ $invoice->customer ?: '-' }}<br>{{ $invoice->address }}<br>Telp: {{ $invoice->phone ?: '-' }}</td>
        <td>Model: {{ $invoice->car_model ?: '-' }}<br>No Sasis: {{ $invoice->chassis_no ?: '-' }}<br>No Mesin: {{ $invoice->engine_no ?: '-' }}<br>No Polisi: {{ $invoice->plate ?: '-' }}</td>
        <td>Tgl masuk: {{ $invoice->date->format('d/m/Y') }}<br>Jarak tempuh: {{ $invoice->mileage ?: '-' }}<br>Bahan bakar: {{ $invoice->fuel ?: '-' }}<br>Perkiraan selesai: {{ $invoice->finish_at ?: '-' }}<br>Mekanik: {{ $invoice->mechanic ?: '-' }}<br>Pembayaran: {{ $invoice->paid_at ? $invoice->payment.', '.$invoice->paid_at->format('d/m/Y') : '-' }}</td>
    </tr></table>
    <table class="frame"><tr><td style="width:25%">Keluhan</td><td>{{ $invoice->complaint ?: '-' }}</td></tr></table>
    <table class="frame"><tr><td style="width:25%">Catatan</td><td>{{ $invoice->work_order ?: '-' }}</td></tr></table>
    <table class="items">
        <tr><th>NO</th><th>KODE</th><th>KETERANGAN</th><th class="r">JUMLAH</th><th class="r">HARGA SATUAN</th><th class="r">SUBTOTAL</th></tr>
        @foreach ($groups as $title => $lines)
            @continue($lines->isEmpty())
            <tr><td colspan="6"><b>{{ $title }}</b></td></tr>
            @foreach ($lines as [$code, $name, $qty, $price, $amount])
            <tr><td>{{ $loop->iteration }}.</td><td>{{ $code }}</td><td>{{ $name }}</td><td class="r">{{ $qty }}</td><td class="r">{{ $price === null ? '' : $n($price) }}</td><td class="r">{{ $n($amount) }}</td></tr>
            @endforeach
        @endforeach
    </table>
    <table class="sum">
        <tr><td>ESTIMASI PEKERJAAN</td><td class="r">{{ $n($subtotal) }}</td></tr>
        <tr><td>DISKON</td><td class="r">{{ $n($invoice->discount) }}</td></tr>
        <tr><td>TOTAL SETELAH DISKON</td><td class="r">{{ $n($subtotal - $invoice->discount) }}</td></tr>
        <tr><td>PPN {{ (float) $invoice->tax_percent }}%</td><td class="r">{{ $n($invoice->tax) }}</td></tr>
        <tr><td><b>TOTAL BAYAR</b></td><td class="r"><b>Rp {{ $n($invoice->total) }}</b></td></tr>
    </table>
    @unless ($invoice->cancelled_at)
    <p class="r"><span style="display:inline-block;border:3px solid {{ $invoice->paid_at ? '#1c6b42' : '#a8323e' }};color:{{ $invoice->paid_at ? '#1c6b42' : '#a8323e' }};padding:4px 18px;font-size:1.2rem;font-weight:700">{{ $invoice->paid_at ? 'LUNAS' : 'BELUM LUNAS' }}</span></p>
    @endunless
    <table class="sign"><tr><td>Pelanggan<br><br><br>(..................)</td><td>Hormat kami<br><br><br>(..................)</td></tr></table>
</div>
@if (! $invoice->paid_at && ! $invoice->cancelled_at)
<div class="box noprint">
    <h3>Terima pembayaran: Rp {{ $n($invoice->total) }}</h3>
    <form method="post" action="{{ route('invoices.pay', $invoice) }}" class="grid" onsubmit="return confirm('Tandai nota ini lunas?')">
        @csrf
        <label>Metode <select name="payment"><option>Tunai</option><option>Transfer</option><option>QRIS</option></select></label>
        <div><button>Tandai lunas</button>
        @if ($invoice->phone)<a class="btn ghost" target="_blank" href="https://wa.me/{{ preg_replace('/^0/', '62', preg_replace('/\D/', '', $invoice->phone)) }}?text={{ rawurlencode("Halo {$invoice->customer}, nota {$invoice->number} sebesar Rp {$n($invoice->total)} belum lunas. Terima kasih. ".config('company.name')) }}">Ingatkan via WA</a>@endif</div>
    </form>
</div>
@endif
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
