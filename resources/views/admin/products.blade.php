@extends('layout')
@section('content')
<h1>{{ $editing ? 'Ubah barang' : 'Stok barang' }}</h1>
<form method="post" class="box grid" action="{{ $editing ? route('products.update', $editing) : route('products.store') }}">
    @csrf @if ($editing) @method('put') @endif
    @foreach (['code' => 'Kode', 'name' => 'Nama barang', 'buy_price' => 'Harga beli', 'sell_price' => 'Harga jual', 'stock' => 'Stok', 'min_stock' => 'Stok minimum'] as $field => $label)
        <label>{{ $label }}
            <input name="{{ $field }}" type="{{ in_array($field, ['code', 'name']) ? 'text' : 'number' }}" min="0" @required($field !== 'code' || $editing) @if ($field === 'code') placeholder="Scan barcode pabrik, atau kosongkan" onkeydown="if (event.key === 'Enter') event.preventDefault()" @endif value="{{ old($field, $editing?->$field) }}">
        </label>
    @endforeach
    <label>Kategori <select name="category">@foreach (\App\Models\Product::CATEGORIES as $c)<option @selected(old('category', $editing?->category ?? 'Lainnya') === $c)>{{ $c }}</option>@endforeach</select></label>
    <div><button>{{ $editing ? 'Simpan barang' : 'Tambah barang' }}</button></div>
    <div>
        <button type="button" data-scan="code">Scan kode pakai kamera</button>
        <div id="reader-code" style="max-width:360px"></div>
    </div>
</form>
@unless ($editing)
<p><a class="btn ghost" href="{{ route('products.labels') }}">Cetak semua label barcode</a></p>
@include('admin.export', ['route' => 'products.export'])
<form class="box">
    <input name="q" value="{{ request('q') }}" placeholder="Cari kode atau nama, lalu tekan Enter">
    <button type="button" data-scan="q">Cari dengan kamera</button>
    <div id="reader-q" style="max-width:360px"></div>
</form>
<div class="scroll"><table>
    <tr><th>Kode</th><th>Nama</th><th class="r">Jual</th><th class="r">Stok</th><th>Tambah stok</th><th></th></tr>
    @forelse ($products as $product)
    <tr>
        <td>{{ $product->code }}</td><td>{{ $product->name }}<br><span class="mute">{{ $product->category }}</span></td>
        <td class="r">{{ number_format($product->sell_price, 0, ',', '.') }}</td>
        <td @class(['r', 'low' => $product->stock <= $product->min_stock])>{{ $product->stock }}</td>
        <td><form class="inline" method="post" action="{{ route('products.restock', $product) }}">@csrf<input type="number" name="qty" min="1" required aria-label="Jumlah"><button>Tambah</button></form></td>
        <td><a href="{{ route('products.edit', $product) }}">Ubah</a>
            <a href="{{ route('products.labels', ['id' => $product->id, 'n' => max(1, $product->stock)]) }}">Label</a>
            <form class="inline" method="post" action="{{ route('products.destroy', $product) }}" onsubmit="return confirm('Hapus barang ini?')">@csrf @method('delete')<button class="del">Hapus</button></form></td>
    </tr>
    @empty
    <tr><td colspan="6">Belum ada barang. Isi formulir di atas.</td></tr>
    @endforelse
</table></div>
@endunless
<script src="https://cdnjs.cloudflare.com/ajax/libs/html5-qrcode/2.3.8/html5-qrcode.min.js"></script>
<script>
let camera, cameraTarget, busy = false;
async function stopCamera() {
    if (!camera) return;
    const c = camera;
    camera = null;
    await c.stop();
    c.clear();
}
for (const button of document.querySelectorAll('[data-scan]')) {
    button.onclick = async () => {
        if (busy) return;
        busy = true;
        const name = button.dataset.scan;
        const wasOpen = camera && cameraTarget === name;
        try {
            await stopCamera();
            if (wasOpen) return; // tekan lagi = tutup kamera
            if (!window.Html5Qrcode) return alert('Pemindai kamera gagal dimuat. Cek koneksi internet.');
            const scanner = new Html5Qrcode('reader-' + name);
            await scanner.start({ facingMode: 'environment' }, { fps: 10, qrbox: { width: 260, height: 120 } }, async code => {
                if (camera !== scanner) return;
                await stopCamera();
                const input = button.form.elements[name];
                input.value = code.trim();
                if (name === 'q') button.form.submit();
            });
            camera = scanner;
            cameraTarget = name;
        } catch {
            alert('Kamera tidak bisa dibuka. Perlu izin kamera dan alamat HTTPS.');
        } finally {
            busy = false;
        }
    };
}
</script>
@endsection
