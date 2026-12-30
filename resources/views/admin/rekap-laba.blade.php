{{-- Tabel laba bersih, dipakai laporan harian dan bulanan. Butuh $s (ringkasan) dan $rp. --}}
@php
    $rates = \App\Http\Controllers\RekapController::RATES;
    $sales = \App\Http\Controllers\RekapController::SALES;
    // Sumber tanpa pendapatan sendiri: hanya mengurangi laba.
    $extra = array_diff_key(\App\Http\Controllers\RekapController::SOURCES, $sales);
@endphp
<div class="xl laba"><table>
    <tr><th></th>
        @foreach ($sales as $column => $label)
        <th>{{ $label }}@isset($rates[$column]) ({{ $rates[$column] }}%)@endisset</th>
        @endforeach
        @foreach ($extra as $label)<th>{{ $label }}</th>@endforeach<th>Total</th></tr>
    <tr class="gross"><td>Pendapatan</td>
        @foreach ($s['sales'] as $value)<td class="r">{{ $rp($value) }}</td>@endforeach
        @foreach ($extra as $label)<td></td>@endforeach<td class="r">{{ $rp(array_sum($s['sales'])) }}</td></tr>
    <tr class="cut"><td>Potongan persen</td>
        @foreach ($s['share'] as $value)<td class="r">{{ $rp($value) }}</td>@endforeach
        @foreach ($extra as $label)<td></td>@endforeach<td class="r">{{ $rp(array_sum($s['share'])) }}</td></tr>
    <tr class="cut"><td>Pengeluaran</td>
        @foreach ($sales as $column => $label)<td class="r">{{ $rp($s['spend'][$column]) }}</td>@endforeach
        @foreach ($extra as $column => $label)<td class="r">{{ $rp($s['spend'][$column]) }}</td>@endforeach<td class="r">{{ $rp(array_sum($s['spend'])) }}</td></tr>
    <tr class="total"><td>LABA BERSIH (masuk bank)</td>
        @foreach ($sales as $column => $label)<td class="r">{{ $rp($s['sales'][$column] - $s['share'][$column] - $s['spend'][$column]) }}</td>@endforeach
        @foreach ($extra as $column => $label)<td class="r">{{ $rp(-$s['spend'][$column]) }}</td>@endforeach<td class="r">{{ $rp($s['net']) }}</td></tr>
    @isset($wages)
    @php
        // Pembayaran lama yang belum punya sumber dihitung ke Lain-lain.
        $paid = fn ($key) => $wages->filter(fn ($w) => ($w['source'] ?: 'laba') === $key)->sum('amount');
    @endphp
    <tr class="cut"><td>Gaji karyawan</td>
        @foreach ($sales as $column => $label)<td class="r">{{ $rp($paid($column)) }}</td>@endforeach
        @foreach ($extra as $column => $label)<td class="r">{{ $rp($paid($column)) }}</td>@endforeach<td class="r">{{ $rp($wages->sum('amount')) }}</td></tr>
    <tr class="total"><td>SISA SETELAH GAJI</td>
        @foreach ($sales as $column => $label)<td class="r">{{ $rp($s['sales'][$column] - $s['share'][$column] - $s['spend'][$column] - $paid($column)) }}</td>@endforeach
        @foreach ($extra as $column => $label)<td class="r">{{ $rp(-$s['spend'][$column] - $paid($column)) }}</td>@endforeach<td class="r">{{ $rp($s['net'] - $wages->sum('amount')) }}</td></tr>
    @endisset
</table></div>
