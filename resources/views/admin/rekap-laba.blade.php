{{-- Tabel laba bersih, dipakai laporan harian dan bulanan. Butuh $s (ringkasan) dan $rp. --}}
@php
    $rates = \App\Http\Controllers\RekapController::RATES;
    $deductions = ['jasa' => $s['cut']] + $s['share'];
@endphp
<div class="xl laba"><table>
    <tr><th></th>
        @foreach (\App\Http\Controllers\RekapController::SALES as $column => $label)
        <th>{{ $label }}@isset($rates[$column]) ({{ $rates[$column] }}%)@endisset</th>
        @endforeach
        <th>Total</th></tr>
    <tr class="gross"><td>Jumlah</td>
        @foreach ($s['sales'] as $value)<td class="r">{{ $rp($value) }}</td>@endforeach
        <td class="r">{{ $rp(array_sum($s['sales'])) }}</td></tr>
    <tr class="cut"><td>Potongan</td>
        @foreach ($s['sales'] as $column => $value)<td class="r">{{ $rp($deductions[$column]) }}</td>@endforeach
        <td class="r">{{ $rp(array_sum($deductions)) }}</td></tr>
    <tr><td>Laba bersih</td>
        @foreach ($s['sales'] as $column => $value)<td class="r">{{ $rp($value - $deductions[$column]) }}</td>@endforeach
        <td class="r">{{ $rp(array_sum($s['sales']) - array_sum($deductions)) }}</td></tr>
    <tr class="total"><td colspan="{{ count($s['sales']) + 1 }}">TOTAL LABA BERSIH</td>
        <td class="r">{{ $rp(array_sum($s['sales']) - array_sum($deductions)) }}</td></tr>
</table></div>
