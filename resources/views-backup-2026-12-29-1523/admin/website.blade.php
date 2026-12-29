@extends('layout')
@section('content')
<h1>{{ $title }}</h1>
<form method="post" enctype="multipart/form-data" class="box">
    @csrf
    @if ($section === 'hero')
        <p><label>Judul besar <input name="hero_title" required value="{{ old('hero_title', config('company.hero_title', 'Perawatan mobil yang jelas biayanya, rapi pengerjaannya.')) }}"></label></p>
        <p><label>Kalimat di bawah judul <input name="hero_text" required value="{{ old('hero_text', config('company.hero_text', 'Ambil nomor antrean dari rumah, pantau status perbaikan, dan terima nota rinci setelah selesai.')) }}"></label></p>
        <p><label>Foto latar (bengkel atau teknisi, melebar) <input type="file" name="photo" accept="image/*" data-resize></label></p>
    @elseif ($section === 'info')
        @foreach (['name' => 'Nama bengkel', 'tagline' => 'Tagline', 'address' => 'Alamat', 'phone' => 'Telepon', 'whatsapp' => 'Nomor WhatsApp', 'hours' => 'Jam buka'] as $field => $label)
            <p><label>{{ $label }} <input name="{{ $field }}" required value="{{ old($field, config("company.$field")) }}"></label></p>
        @endforeach
    @elseif ($section === 'partner')
        <p><label>Nama partner <input name="name" required></label></p>
        <p><label>Logo (boleh kosong, maksimal 2 MB) <input type="file" name="logo" accept=".png,.jpg,.jpeg,.webp"></label></p>
    @elseif ($section === 'portofolio')
        <p><label>Keterangan pekerjaan <input name="title" required placeholder="contoh: Tune up Avanza"></label></p>
        <p><label>Foto <input type="file" name="photo" accept="image/*" data-resize required></label></p>
    @else
        <p class="mute">Isi nama dan alamat atau koordinat, misalnya -8.6705,115.2126. Kosongkan baris untuk menghapusnya.</p>
        @foreach (array_merge(array_map(null, array_keys(config('showcase.locations')), array_values(config('showcase.locations'))), [['', ''], ['', '']]) as [$name, $place])
            <p class="grid"><label>Nama <input name="names[]" value="{{ $name }}"></label><label>Alamat / koordinat <input name="places[]" value="{{ $place }}"></label></p>
        @endforeach
    @endif
    <button>{{ in_array($section, ['partner', 'portofolio']) ? 'Tambah' : 'Simpan' }}</button>
</form>
@if ($section === 'hero' && file_exists(public_path('img/bengkel.jpg')))
<form method="post" class="box" onsubmit="return confirm('Hapus foto latar?')">@csrf @method('delete')
    <img src="{{ asset('img/bengkel.jpg') }}?v={{ filemtime(public_path('img/bengkel.jpg')) }}" alt="Foto latar" style="max-width:320px;width:100%;display:block">
    <button class="del">Hapus foto</button></form>
@endif
@if ($section === 'partner' || $section === 'portofolio')
<div class="gallery">
    @foreach ($section === 'partner' ? $partners : $photos as $key => $item)
    <form method="post" class="box" onsubmit="return confirm('Hapus item ini?')">@csrf @method('delete')
        @if ($section === 'partner')
            <b>{{ $item['name'] }}</b>@if ($item['logo'])<img src="{{ asset('img/partners/'.$item['logo']) }}" alt="" style="max-height:70px;max-width:100%;display:block">@endif
            <input type="hidden" name="index" value="{{ $key }}">
        @else
            <img src="{{ asset('img/portfolio/'.rawurlencode($item)) }}" alt="" style="width:100%;aspect-ratio:4/3;object-fit:cover">
            <input type="hidden" name="name" value="{{ $item }}">
        @endif
        <button class="del">Hapus</button></form>
    @endforeach
</div>
@endif
<script>
// Foto besar dari HP diperkecil dulu supaya tidak gagal diunggah.
document.querySelectorAll('[data-resize]').forEach(input => input.onchange = async () => {
    const button = input.form.querySelector('button');
    button.disabled = true;
    try {
        const image = await createImageBitmap(input.files[0]);
        const scale = Math.min(1, 1600 / image.width);
        const canvas = Object.assign(document.createElement('canvas'), { width: image.width * scale, height: image.height * scale });
        canvas.getContext('2d').drawImage(image, 0, 0, canvas.width, canvas.height);
        const blob = await new Promise(done => canvas.toBlob(done, 'image/jpeg', 0.8));
        const files = new DataTransfer();
        files.items.add(new File([blob], 'foto.jpg', { type: 'image/jpeg' }));
        input.files = files.files;
    } catch (error) {
        alert('Foto tidak bisa dibaca. Gunakan format JPG atau PNG.');
        input.value = '';
    }
    button.disabled = false;
});
</script>
@endsection
