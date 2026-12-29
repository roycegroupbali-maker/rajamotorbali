@extends('layout')
@section('content')
<h1>{{ $editing ? 'Ubah barang' : 'Stok barang' }}</h1>
<form method="post" class="box grid" action="{{ $editing ? route('products.update', $editing) : route('products.store') }}">
    @csrf @if ($editing) @method('put') @endif
    @foreach (['code' => 'Kode', 'name' => 'Nama barang', 'buy_price' => 'Harga beli', 'sell_price' => 'Harga jual', 'stock' => 'Stok', 'min_stock' => 'Stok minimum'] as $field => $label)
        <label>{{ $label }}
            <input name="{{ $field }}" type="{{ in_array($field, ['code', 'name']) ? 'text' : 'number' }}" min="0" required value="{{ old($field, $editing?->$field) }}">
        </label>
    @endforeach
    <label>Kategori <select name="category">@foreach (\App\Models\Product::CATEGORIES as $c)<option @selected(old('category', $editing?->category ?? 'Lainnya') === $c)>{{ $c }}</option>@endforeach</select></label>
    <div><button>{{ $editing ? 'Simpan barang' : 'Tambah barang' }}</button></div>
</form>
@unless ($editing)
@include('admin.export', ['route' => 'products.export'])
<form class="box"><input name="q" value="{{ request('q') }}" placeholder="Cari kode atau nama, lalu tekan Enter"></form>
<div class="scroll"><table>
    <tr><th>Kode</th><th>Nama</th><th class="r">Jual</th><th class="r">Stok</th><th>Tambah stok</th><th></th></tr>
    @forelse ($products as $product)
    <tr>
        <td>{{ $product->code }}</td><td>{{ $product->name }}<br><span class="mute">{{ $product->category }}</span></td>
        <td class="r">{{ number_format($product->sell_price, 0, ',', '.') }}</td>
        <td @class(['r', 'low' => $product->stock <= $product->min_stock])>{{ $product->stock }}</td>
        <td><form class="inline" method="post" action="{{ route('products.restock', $product) }}">@csrf<input type="number" name="qty" min="1" required aria-label="Jumlah"><button>Tambah</button></form></td>
        <td><a href="{{ route('products.edit', $product) }}">Ubah</a>
            <form class="inline" method="post" action="{{ route('products.destroy', $product) }}" onsubmit="return confirm('Hapus barang ini?')">@csrf @method('delete')<button class="del">Hapus</button></form></td>
    </tr>
    @empty
    <tr><td colspan="6">Belum ada barang. Isi formulir di atas.</td></tr>
    @endforelse
</table></div>
@endunless
@endsection
