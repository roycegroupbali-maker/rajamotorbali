@extends('layout')
@section('content')
<h1>Ringkasan hari ini</h1>
<p class="mute">{{ now()->locale('id')->translatedFormat('l, d F Y') }}</p>
<div class="grid">
    <a class="box card" href="{{ route('bookings.index') }}">Antrean aktif<div class="num">{{ $queue }}</div></a>
    <div class="box card">Uang masuk<div class="num in">Rp {{ number_format($income, 0, ',', '.') }}</div></div>
    <div class="box card">Uang keluar<div class="num out">Rp {{ number_format($expense, 0, ',', '.') }}</div></div>
    <a class="box card red" href="#restock">Perlu restock<div class="num">{{ $lowStock->count() }}</div></a>
</div>
<p><a class="btn" href="{{ route('invoices.create') }}">Buat nota</a> <a class="btn ghost" href="{{ route('products.index') }}">Kelola stok</a> <a class="btn ghost" href="{{ route('cash.index') }}">Pembukuan</a></p>
<div class="two">
    @include('admin.profit', ['p' => $day, 'title' => 'Laba hari ini'])
    @include('admin.profit', ['p' => $monthly, 'title' => 'Laba bulan ini'])
</div>
<div class="box" id="restock"><h3>Barang yang harus di-restock</h3>
    @if ($lowStock->isEmpty())<p class="mute">Semua stok di atas batas minimum.</p>@else
    <div class="scroll"><table>
        <tr><th>Barang</th><th class="r">Sisa</th><th class="r">Minimum</th><th>Status</th><th>Tambah stok</th></tr>
        @foreach ($lowStock as $product)
        <tr><td>{{ $product->name }}</td><td class="r">{{ $product->stock }}</td><td class="r">{{ $product->min_stock }}</td>
            <td><span class="badge batal">{{ $product->stock === 0 ? 'Habis' : 'Menipis' }}</span></td>
            <td><form class="inline" method="post" action="{{ route('products.restock', $product) }}">@csrf<input type="number" name="qty" min="1" value="{{ max(1, $product->min_stock * 2 - $product->stock) }}" aria-label="Jumlah"><button>Tambah</button></form></td></tr>
        @endforeach
    </table></div>@endif
</div>
<details class="box"><summary>Ganti password</summary>
    <form method="post" action="{{ route('password') }}">@csrf @method('put')
        <p><label>Password lama <input type="password" name="current_password" required></label></p>
        <p><label>Password baru (minimal 8 karakter) <input type="password" name="password" required></label></p>
        <p><label>Ulangi password baru <input type="password" name="password_confirmation" required></label></p>
        <button>Ganti password</button>
    </form>
</details>
@endsection
