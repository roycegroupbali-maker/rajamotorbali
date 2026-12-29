@extends('layout')
@section('content')
<h1>{{ $invoice ? 'Ubah nota '.$invoice->number : 'Buat nota' }}</h1>
<form method="post" action="{{ $invoice ? route('invoices.update', $invoice) : route('invoices.store') }}">
    @csrf
    @if ($invoice) @method('put') @endif
    <div class="box grid">
        <label>Nama pelanggan <input name="customer" value="{{ old('customer', $invoice?->customer ?? request('customer')) }}"></label>
        <label>Plat nomor <input name="plate" value="{{ old('plate', $invoice?->plate ?? request('plate')) }}"></label>
        <label>Mekanik <input name="mechanic" value="{{ old('mechanic', $invoice?->mechanic) }}"></label>
        <label>Pembayaran <select name="payment">@foreach (['Tunai', 'Transfer', 'QRIS'] as $method)<option @selected(old('payment', $invoice?->payment) === $method)>{{ $method }}</option>@endforeach</select></label>
    </div>
    <div id="rows"></div>
    <p><button type="button" id="add">Tambah baris</button></p>
    <h2>Total: <span id="total">Rp 0</span></h2>
    @if ($invoice)<p><label style="max-width:320px">Password Anda (verifikasi) <input type="password" name="password" required autocomplete="current-password"></label></p>@endif
    <button>Simpan nota</button>
</form>
<template id="row">
    <div class="box grid">
        <label>Barang
            <select data-f="product_id">
                <option value="">Jasa / lainnya (ketik nama)</option>
                @foreach ($products as $product)
                    <option value="{{ $product->id }}" data-name="{{ $product->name }}" data-price="{{ $product->sell_price }}">{{ $product->name }} (stok {{ $product->stock }})</option>
                @endforeach
            </select>
        </label>
        <label>Nama <input data-f="name" required></label>
        <label>Jumlah <input data-f="qty" type="number" min="1" value="1" required></label>
        <label>Harga <input data-f="price" type="number" min="0" required></label>
        <div><button type="button" class="del">Hapus baris</button></div>
    </div>
</template>
<script>
const rows = document.getElementById('rows');
const old = @json(array_values(old('items', $invoice ? $invoice->items->toArray() : [])));
let index = 0;
const total = () => {
    let sum = 0;
    for (const row of rows.children) sum += row.querySelector('[data-f=qty]').value * row.querySelector('[data-f=price]').value;
    document.getElementById('total').textContent = 'Rp ' + sum.toLocaleString('id-ID');
};
function add(values = {}) {
    const row = document.getElementById('row').content.firstElementChild.cloneNode(true);
    const field = f => row.querySelector(`[data-f=${f}]`);
    for (const el of row.querySelectorAll('[data-f]')) {
        el.name = `items[${index}][${el.dataset.f}]`;
        if (values[el.dataset.f] != null) el.value = values[el.dataset.f];
    }
    index++;
    field('product_id').onchange = e => {
        const option = e.target.selectedOptions[0];
        field('name').value = option.dataset.name ?? '';
        field('price').value = option.dataset.price ?? '';
        total();
    };
    row.querySelector('.del').onclick = () => { if (rows.children.length > 1) row.remove(); total(); };
    rows.append(row);
    total();
}
document.getElementById('add').onclick = () => add();
rows.oninput = total;
old.length ? old.forEach(add) : add();
</script>
@endsection
