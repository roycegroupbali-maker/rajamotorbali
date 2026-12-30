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
        <label>Status pembayaran <select name="status_bayar">@foreach (['lunas' => 'Bayar sekarang (lunas)', 'belum' => 'Bayar nanti (belum lunas)'] as $value => $label)<option value="{{ $value }}" @selected(old('status_bayar', $invoice && ! $invoice->paid_at ? 'belum' : 'lunas') === $value)>{{ $label }}</option>@endforeach</select></label>
        <label>Metode pembayaran <select name="payment">@foreach (['Tunai', 'Transfer', 'QRIS'] as $method)<option @selected(old('payment', $invoice?->payment) === $method)>{{ $method }}</option>@endforeach</select></label>
        <label>Biaya service (Rp) <input type="number" name="service_fee" id="fee" min="0" value="{{ old('service_fee', $invoice?->service_fee ?? 0) }}" oninput="total()"></label>
        @foreach (['phone' => 'Telepon', 'address' => 'Alamat', 'car_model' => 'Model mobil', 'chassis_no' => 'No sasis', 'engine_no' => 'No mesin', 'mileage' => 'Jarak tempuh (km)', 'fuel' => 'Bahan bakar', 'finish_at' => 'Perkiraan selesai'] as $f => $label)
        <label>{{ $label }} <input name="{{ $f }}" value="{{ old($f, $invoice?->$f) }}"></label>
        @endforeach
        <label>Keluhan <textarea name="complaint" rows="2">{{ old('complaint', $invoice?->complaint) }}</textarea></label>
        <label>Catatan untuk pelanggan <textarea name="work_order" rows="2">{{ old('work_order', $invoice?->work_order) }}</textarea></label>
    </div>
    <div class="box">
        <label>Scan barcode <input id="scan" placeholder="Arahkan scanner ke barcode" autocomplete="off" autofocus></label>
        <button type="button" id="camera">Scan pakai kamera</button>
        <div id="reader" style="max-width:360px"></div>
    </div>
    <div id="rows"></div>
    <p><button type="button" id="add">Tambah baris</button></p>
    <div class="box grid">
        <label>Diskon (Rp) <input type="number" name="discount" id="discount" min="0" value="{{ old('discount', $invoice?->discount ?? 0) }}" oninput="total()"></label>
        <label>PPN (%) <input type="number" name="tax_percent" id="tax" min="0" max="100" step="0.01" value="{{ old('tax_percent', $invoice?->tax_percent ?? 0) }}" oninput="total()"></label>
    </div>
    <h2>Total: <span id="total">Rp 0</span></h2>
    @if ($invoice)<p><label style="max-width:320px">Password Anda (verifikasi) <input type="password" name="password" required autocomplete="current-password"></label></p>@endif
    <button>Simpan nota</button>
</form>
<dialog id="popup">
    <form method="dialog">
        <h2 id="pname"></h2>
        <p id="pinfo"></p>
        <label>Berapa pcs? <input id="pqty" type="number" min="1" value="1" required></label>
        <p><button value="ok">Tambahkan</button> <button value="batal" formnovalidate class="del">Batal</button></p>
    </form>
</dialog>
<template id="row">
    <div class="box grid">
        <label>Barang
            <select data-f="product_id">
                <option value="">Jasa / lainnya (ketik nama)</option>
                @foreach ($products as $product)
                    <option value="{{ $product->id }}" data-code="{{ $product->code }}" data-stock="{{ $product->stock }}" data-name="{{ $product->name }}" data-price="{{ $product->sell_price }}">{{ $product->name }} (stok {{ $product->stock }})</option>
                @endforeach
            </select>
        </label>
        <label>Kelompok (jika bukan dari stok) <select data-f="kind"><option value="jasa">Jasa perbaikan</option><option value="part">Spare part</option><option value="lain">Lain-lain</option></select></label>
        <label>Nama <input data-f="name" required></label>
        <label>Jumlah <input data-f="qty" type="number" min="1" value="1" required></label>
        <label>Harga <input data-f="price" type="number" min="0" required></label>
        <label>Jasa pasang (Rp) <input data-f="service" type="number" min="0" value="0"></label>
        <div><button type="button" class="del">Hapus baris</button></div>
    </div>
</template>
@include('admin.scanner-config')
<script>
const rows = document.getElementById('rows');
const old = @json(array_values(old('items', $invoice ? $invoice->items->toArray() : [])));
let index = 0;
const total = () => {
    let sum = Number(document.getElementById('fee').value);
    for (const row of rows.children) sum += row.querySelector('[data-f=qty]').value * row.querySelector('[data-f=price]').value + Number(row.querySelector('[data-f=service]').value);
    sum -= Number(document.getElementById('discount').value);
    sum += Math.round(sum * document.getElementById('tax').value / 100);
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

const scan = document.getElementById('scan');
const popup = document.getElementById('popup');
const qty = document.getElementById('pqty');
const options = [...document.getElementById('row').content.querySelectorAll('option[data-code]')];
let found;

function pick(code) {
    if (popup.open || !code.trim()) return;
    const norm = c => c.trim().toLowerCase().replace(/^0(?=\d{12}$)/, '');
    found = options.find(o => norm(o.dataset.code) === norm(code));
    scan.value = '';
    if (!found) return alert('Barcode ' + code + ' tidak ada di stok.');
    document.getElementById('pname').textContent = found.dataset.name;
    document.getElementById('pinfo').textContent = 'Rp ' + Number(found.dataset.price).toLocaleString('id-ID') + ' · stok ' + found.dataset.stock;
    qty.value = 1;
    popup.returnValue = '';
    popup.showModal();
    qty.select();
}
popup.onclose = () => {
    if (popup.returnValue === 'ok') {
        const get = (row, f) => row.querySelector(`[data-f=${f}]`);
        const list = [...rows.children];
        // Barang sama: jumlahnya ditambahkan. Baris kosong: dipakai dulu.
        const same = list.find(r => get(r, 'product_id').value === found.value);
        const empty = list.find(r => !get(r, 'product_id').value && !get(r, 'name').value);
        if (same) get(same, 'qty').value = Number(get(same, 'qty').value) + Number(qty.value);
        else {
            if (empty) empty.remove();
            add({ product_id: found.value, name: found.dataset.name, price: found.dataset.price, qty: qty.value });
        }
        total();
    }
    scan.focus();
};
scan.onkeydown = e => {
    if (e.key === 'Enter') { e.preventDefault(); pick(scan.value); }
};

let camera;
const stop = async () => { const c = camera; camera = null; await c.stop(); c.clear(); };
document.getElementById('camera').onclick = async () => {
    if (camera) return stop();
    if (!window.BarcodeDetectionAPI) return alert('Pemindai kamera gagal dimuat. Cek koneksi internet.');
    camera = new Scanner('reader');
    try {
        await camera.start(async code => {
            if (!camera) return;
            await stop();
            pick(code);
        });
    } catch {
        camera = null;
        alert('Kamera tidak bisa dibuka. Perlu izin kamera dan alamat HTTPS.');
    }
};
</script>
@endsection
