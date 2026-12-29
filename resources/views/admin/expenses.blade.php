@extends('layout')
@section('content')
<h1>Biaya operasional</h1>
<form method="post" action="{{ route('expenses.store') }}" class="box grid noprint">
    @csrf
    <label>Tanggal <input type="date" name="date" value="{{ today()->toDateString() }}" required></label>
    <label>Jenis biaya <select name="account">@foreach ($accounts as $account)<option>{{ $account }}</option>@endforeach</select></label>
    <label>Keterangan <input name="description" required></label>
    <label>Jumlah (Rp) <input type="number" name="amount" min="1" required></label>
    <div><button>Simpan biaya</button></div>
</form>
@include('admin.period')
<div class="scroll"><table>
    <tr><th>Tanggal</th><th>Jenis</th><th>Keterangan</th><th class="r">Jumlah</th><th></th></tr>
    @forelse ($entries as $entry)
    <tr><td>{{ $entry->date->format('d/m/Y') }}</td><td>{{ $entry->account }}</td><td>{{ $entry->description }}</td><td class="r">Rp {{ number_format($entry->amount, 0, ',', '.') }}</td>
        <td><form method="post" action="{{ route('cash.destroy', $entry) }}" onsubmit="return confirm('Hapus biaya ini?')">@csrf @method('delete')<button class="del">Hapus</button></form></td></tr>
    @empty
    <tr><td colspan="5">Belum ada biaya di periode ini.</td></tr>
    @endforelse
    <tr class="total"><td colspan="3">Total</td><td class="r">Rp {{ number_format($entries->sum('amount'), 0, ',', '.') }}</td><td></td></tr>
</table></div>
@endsection
