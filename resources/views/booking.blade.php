@extends('layout')
@section('content')
<h1>Booking antrean perbaikan</h1>
<p class="mute">Nomor antrean berlaku untuk tanggal yang Anda pilih.</p>
<form method="post" class="box grid">
    @csrf
    <label>Tanggal datang <input type="date" name="date" min="{{ today()->toDateString() }}" max="{{ today()->addDays(30)->toDateString() }}" value="{{ old('date', today()->toDateString()) }}" required></label>
    @foreach (['name' => 'Nama', 'phone' => 'Nomor WhatsApp', 'plate' => 'Plat nomor', 'motor' => 'Jenis mobil'] as $field => $label)
        <label>{{ $label }} <input name="{{ $field }}" value="{{ old($field) }}" required></label>
    @endforeach
    <label>Email (boleh kosong) <input type="email" name="email" value="{{ old('email') }}"></label>
    <label style="grid-column:1/-1">Keluhan <textarea name="complaint" rows="3" required>{{ old('complaint') }}</textarea></label>
    <div><button>Ambil nomor antrean</button></div>
</form>
@endsection
