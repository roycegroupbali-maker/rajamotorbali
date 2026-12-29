@extends('layout')
@section('title', $title)
@section('content')
<p class="noprint"><button onclick="window.print()">Simpan PDF / Cetak</button></p>
<h1>{{ config('company.name') }}</h1>
<p><b>{{ $title }}</b></p>
<div class="scroll"><table>
    <tr>@foreach ($header as $cell)<th>{{ $cell }}</th>@endforeach</tr>
    @foreach ($rows as $row)
    <tr>@foreach ($row as $cell)<td @class(['r' => is_int($cell)])>{{ is_int($cell) ? number_format($cell, 0, ',', '.') : $cell }}</td>@endforeach</tr>
    @endforeach
</table></div>
@endsection
