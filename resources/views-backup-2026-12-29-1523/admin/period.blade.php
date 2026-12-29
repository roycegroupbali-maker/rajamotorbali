<form class="box grid noprint" id="filter">
    <label>Periode <select name="periode">@foreach (\App\Support\Period::TYPES as $value => $text)<option value="{{ $value }}" @selected($value === $period['type'])>{{ $text }}</option>@endforeach</select></label>
    <label data-for="hari minggu">Tanggal <input type="date" name="tanggal" value="{{ $period['date'] }}"></label>
    <label data-for="bulan">Bulan <input type="month" name="bulan" value="{{ $period['month'] }}"></label>
    <label data-for="tahun">Tahun <input type="number" name="tahun" min="2000" max="2100" value="{{ $period['year'] }}"></label>
    <label data-for="rentang">Dari <input type="date" name="dari" value="{{ $period['from']->toDateString() }}"></label>
    <label data-for="rentang">Sampai <input type="date" name="sampai" value="{{ $period['to']->toDateString() }}"></label>
    {{ $extra ?? '' }}
    <div><button>Tampilkan</button></div>
</form>
<script>
(() => {
    const select = document.querySelector('#filter [name=periode]');
    const show = () => document.querySelectorAll('#filter [data-for]').forEach(el => el.hidden = !el.dataset.for.split(' ').includes(select.value));
    select.onchange = show;
    show();
})();
</script>
