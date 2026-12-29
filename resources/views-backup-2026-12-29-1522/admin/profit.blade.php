<div class="box">
    <h3>{{ $title }}</h3>
    <table>
        @foreach (['Penjualan ('.$p['count'].' nota)' => $p['sales'], 'Modal barang terjual' => -$p['cost'], 'Laba kotor' => $p['gross'], 'Biaya operasional' => -$p['expense'], 'Pendapatan lain' => $p['other'], 'Laba bersih' => $p['net']] as $label => $value)
        <tr @class(['total' => str_starts_with($label, 'Laba'), 'low' => $value < 0 && str_starts_with($label, 'Laba')])><td>{{ $label }}</td><td class="r">{{ $value < 0 ? '-' : '' }}Rp {{ number_format(abs($value), 0, ',', '.') }}</td></tr>
        @endforeach
    </table>
</div>
