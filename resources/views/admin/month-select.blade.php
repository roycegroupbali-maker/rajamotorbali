{{-- Pilih bulan lewat kalender: tanggal mana saja, yang dikirim hanya bulan-tahunnya. Butuh $value (Y-m). --}}
<input type="date" value="{{ $value }}-01" min="2000-01-01" max="2100-12-31" oninput="if (this.value >= '2000') this.nextElementSibling.value = this.value.slice(0, 7)">
<input type="hidden" name="bulan" value="{{ $value }}">
<small class="mute">Ditampilkan: {{ \Illuminate\Support\Carbon::parse($value.'-01')->locale('id')->translatedFormat('F Y') }}</small>
