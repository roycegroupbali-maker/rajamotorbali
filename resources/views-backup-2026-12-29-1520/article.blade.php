@extends('layout')
@section('title', $article['title'].' | '.config('company.name'))
@section('content')
<article class="box read">
    <a href="/#tips">← Semua tips</a>
    <h1>{{ $article['title'] }}</h1>
    <p class="mute">{{ $article['intro'] }}</p>
    @foreach ($article['body'] as $paragraph)<p>{{ $paragraph }}</p>@endforeach
    <a class="btn" href="{{ route('booking') }}">Booking pemeriksaan</a>
</article>
@endsection
