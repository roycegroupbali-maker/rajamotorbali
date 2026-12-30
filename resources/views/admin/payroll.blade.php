@extends('layout')
@section('content')
<h1>Gaji karyawan</h1>
<form method="post" action="{{ route('employees.store') }}" class="box grid">
    @csrf
    <label>Nama <input name="name" required></label>
    <label>Jabatan <input name="position"></label>
    <label>Gaji pokok per bulan <input type="number" name="salary" min="1" required></label>
    <div><button>Tambah karyawan</button></div>
</form>
<form class="box grid"><label>Bulan gaji @include('admin.month-select', ['value' => $month])</label><div><button>Tampilkan</button></div></form>
<p><b>Total dibayar bulan ini: Rp {{ number_format($paid->sum(fn ($p) => $p->cashEntry->amount), 0, ',', '.') }}</b></p>
@forelse ($employees as $employee)
<div class="box">
    <h3>{{ $employee->name }} <span class="mute">{{ $employee->position }}{{ $employee->active ? '' : ' (nonaktif)' }}</span></h3>
    <form method="post" action="{{ route('employees.update', $employee) }}" class="grid">@csrf @method('put')
        <label>Gaji pokok <input type="number" name="salary" min="1" value="{{ $employee->salary }}" required></label>
        <label><input type="checkbox" name="active" value="1" style="width:auto" @checked($employee->active)> Masih bekerja</label>
        <div><button>Simpan</button></div>
    </form>
    @if ($pay = $paid->get($employee->id))
        <p class="in">Sudah dibayar Rp {{ number_format($pay->cashEntry->amount, 0, ',', '.') }} (bonus {{ number_format($pay->bonus, 0, ',', '.') }}, potongan {{ number_format($pay->deduction, 0, ',', '.') }}) · diambil dari <b>{{ $sources[$pay->source] ?? 'belum dipilih' }}</b></p>
        <form method="post" action="{{ route('cash.destroy', $pay->cash_entry_id) }}" onsubmit="return confirm('Batalkan pembayaran gaji ini?')">@csrf @method('delete')<button class="del">Batalkan pembayaran</button></form>
    @elseif ($employee->active)
        <form method="post" action="{{ route('employees.pay', $employee) }}" class="grid" onsubmit="return confirm('Bayar gaji {{ $month }}?')">@csrf
            <input type="hidden" name="month" value="{{ $month }}">
            <label>Tanggal bayar <input type="date" name="date" value="{{ today()->toDateString() }}" required></label>
            <label>Bonus <input type="number" name="bonus" min="0" value="0"></label>
            <label>Potongan <input type="number" name="deduction" min="0" value="0"></label>
            <label>Gaji diambil dari <select name="source" required>
                <option value="">Pilih sumber</option>
                @foreach ($sources as $key => $label)<option value="{{ $key }}" @selected(old('source') === $key)>{{ $label }}</option>@endforeach
            </select></label>
            <div><button>Bayar gaji</button></div>
        </form>
    @endif
</div>
@empty
<div class="box">Belum ada karyawan.</div>
@endforelse
@endsection
