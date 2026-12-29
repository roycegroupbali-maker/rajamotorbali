@php
    $status = $booking->status ?? 'menunggu';
    $steps = ['menunggu' => 'Antrean', 'dicek' => 'Dicek', 'dikerjakan' => 'Dikerjakan', 'selesai' => 'Selesai', 'diambil' => 'Diambil'];
    $now = array_search($status, array_keys($steps));
    $customer = preg_replace('/^0/', '62', preg_replace('/\D/', '', $booking->phone));
    $wa = $admin
        ? 'https://wa.me/'.$customer.'?text='.rawurlencode("Halo {$booking->name}, kami dari ".config('company.name')." soal booking {$booking->code}.")
        : 'https://wa.me/'.config('company.whatsapp').'?text='.rawurlencode("Halo, saya mau tanya soal booking {$booking->code}.");
    $rows = ['Tanggal datang' => $booking->date->format('d/m/Y'), 'Mobil' => $booking->motor, 'Plat nomor' => $booking->plate];
    if ($booking->estimate) { $rows['Estimasi waktu'] = $booking->estimate; }
    if ($admin) { $rows += ['Nama' => $booking->name, 'WhatsApp' => $booking->phone, 'Email' => $booking->email ?: '-', 'Keluhan' => $booking->complaint]; }
    $button = 'display:inline-block;padding:13px 24px;border-radius:8px;color:#ffffff;font-weight:bold;text-decoration:none;margin:0 6px 10px 0;';
@endphp
<div style="background:#f4f6f9;padding:24px 12px;font-family:Arial,Helvetica,sans-serif;color:#14213d">
<table role="presentation" align="center" width="100%" cellpadding="0" cellspacing="0" style="max-width:560px;margin:auto;background:#ffffff;border-radius:12px;overflow:hidden">
    <tr><td style="padding:22px 28px;border-bottom:4px solid #a8323e">
        <img src="{{ $message->embed(public_path('img/logo.png')) }}" alt="{{ config('company.name') }}" width="170" style="display:block;max-width:170px;height:auto">
    </td></tr>
    <tr><td style="padding:28px">
        <h1 style="margin:0 0 10px;font-size:22px">{{ $title }}</h1>
        <p style="margin:0 0 20px;line-height:1.6;color:#5b677d">
            {{ $admin ? 'Ada data booking yang perlu Anda cek.' : "Halo {$booking->name}, terima kasih sudah mempercayakan mobil Anda kepada kami." }}
        </p>
        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#14213d;border-radius:10px;color:#ffffff">
            <tr>
                <td style="padding:18px 20px">Kode booking<br><b style="font-size:22px;letter-spacing:2px">{{ $booking->code }}</b></td>
                <td align="right" style="padding:18px 20px">Antrean<br><b style="font-size:28px">{{ $booking->queue }}</b></td>
            </tr>
        </table>
        <p style="margin:22px 0 8px">Status: <b style="color:#a8323e">{{ \App\Models\Booking::STATUSES[$status] }}</b></p>
        @if ($status !== 'batal')
        <table role="presentation" width="100%" cellpadding="0" cellspacing="3" style="table-layout:fixed;font-size:11px;text-align:center">
            <tr>
                @foreach (array_values($steps) as $i => $label)
                <td style="border-top:6px solid {{ $i <= $now ? '#a8323e' : '#e2e7ef' }};padding-top:6px">{{ $label }}</td>
                @endforeach
            </tr>
        </table>
        @endif
        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin-top:20px;font-size:14px">
            @foreach ($rows as $label => $value)
            <tr>
                <td style="padding:10px 0;border-bottom:1px solid #e2e7ef;color:#5b677d;width:38%;vertical-align:top">{{ $label }}</td>
                <td style="padding:10px 0;border-bottom:1px solid #e2e7ef">{{ $value }}</td>
            </tr>
            @endforeach
        </table>
        @if ($booking->note)
        <p style="margin:20px 0 0;padding:14px 16px;background:#f4f6f9;border-left:4px solid #a8323e;line-height:1.6"><b>Catatan bengkel</b><br>{{ $booking->note }}</p>
        @endif
        <p style="margin:26px 0 0">
            <a href="{{ $wa }}" style="{{ $button }}background:#1c6b42">{{ $admin ? 'WhatsApp pelanggan' : 'Tanya lewat WhatsApp' }}</a>
            <a href="{{ $admin ? route('bookings.index', ['date' => $booking->date->toDateString()]) : route('status', ['code' => $booking->code]) }}" style="{{ $button }}background:#a8323e">{{ $admin ? 'Buka antrean' : 'Cek status' }}</a>
        </p>
    </td></tr>
    <tr><td style="background:#0d1730;color:#c4cde0;padding:22px 28px;font-size:13px;line-height:1.7">
        <b style="color:#ffffff">{{ config('company.name') }}</b><br>
        {{ config('company.address') }}<br>
        Telepon: <a href="tel:{{ preg_replace('/[^0-9+]/', '', config('company.phone')) }}" style="color:#ffffff">{{ config('company.phone') }}</a><br>
        Jam buka: {{ config('company.hours') }}
    </td></tr>
</table>
</div>
