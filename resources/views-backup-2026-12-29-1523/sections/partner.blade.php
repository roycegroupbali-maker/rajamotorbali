<section id="mitra">
    <h2>Partner kami</h2>
    <div class="grid">
        @php $saved = \App\Support\Site::all()['partners'] ?? null; @endphp
        @if ($saved !== null)
            @foreach ($saved as $partner)<div class="box partner">@if ($partner['logo'])<img src="{{ asset('img/partners/'.$partner['logo']) }}" alt="{{ $partner['name'] }}">@else{{ $partner['name'] }}@endif</div>@endforeach
        @else
        @php $logos = preg_grep('/\.(png|jpe?g|webp)$/i', glob(public_path('img/partners/*'))); @endphp
        @if ($logos)
            @foreach ($logos as $logo)<div class="box partner"><img src="{{ asset('img/partners/'.basename($logo)) }}" alt="{{ pathinfo($logo, PATHINFO_FILENAME) }}"></div>@endforeach
        @else
            @foreach (config('showcase.partners') as $partner)<div class="box partner">{{ $partner }}</div>@endforeach
        @endif
        @endif
    </div>
</section>
