<p class="noprint">
    <a class="btn ghost" href="{{ route($route, request()->query() + ['format' => 'xlsx']) }}">Export Excel</a>
    <a class="btn ghost" target="_blank" href="{{ route($route, request()->query() + ['format' => 'pdf']) }}">Export PDF</a>
</p>
