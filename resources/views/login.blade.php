@extends('layout')
@section('content')
<form method="post" class="box" style="max-width:380px;margin:40px auto">
    @csrf
    <img src="{{ asset('img/logo.png') }}" alt="" style="width:100%;margin-bottom:18px">
    <h1>Masuk ke panel admin</h1>
    <p class="mute">Kelola nota, stok, dan pembukuan.</p>
    <p><label>Email <input type="email" name="email" value="{{ old('email') }}" required autofocus></label></p>
    <p><label>Password <input type="password" name="password" required></label></p>
    <p><label><input type="checkbox" name="remember" style="width:auto"> Ingat saya</label></p>
    <button style="width:100%">Masuk</button>
</form>
@endsection
