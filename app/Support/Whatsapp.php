<?php

namespace App\Support;

use App\Models\Booking;
use Illuminate\Support\Facades\Http;

class Whatsapp
{
    // 0812-xxx, +62 812 xxx, dan 812xxx disamakan menjadi 62812xxx.
    public static function number(?string $phone): string
    {
        $digits = preg_replace('/\D/', '', (string) $phone);

        return preg_replace('/^(0|(?=8))/', '62', $digits);
    }

    // Pesan yang gagal tidak membatalkan booking.
    public static function send(?string $phone, string $message): bool
    {
        $token = config('services.fonnte.token');
        $target = self::number($phone);

        if (! $token || ! $target) {
            return false;
        }

        return rescue(fn () => Http::timeout(10)->asForm()
            ->withHeaders(['Authorization' => $token])
            ->post('https://api.fonnte.com/send', ['target' => $target, 'message' => $message])
            ->json('status') === true, false);
    }

    public static function statusText(Booking $booking): string
    {
        $lines = [
            "Kode: *{$booking->code}*",
            "Antrean {$booking->queue}, {$booking->date->format('d/m/Y')}",
            "{$booking->motor} ({$booking->plate})",
            'Status: *'.Booking::STATUSES[$booking->status].'*',
        ];
        if ($booking->estimate && in_array($booking->status, ['menunggu', 'dicek', 'dikerjakan'])) {
            $lines[] = "Estimasi: {$booking->estimate}";
        }
        if ($booking->note) {
            $lines[] = "Catatan bengkel: {$booking->note}";
        }

        return implode("\n", $lines);
    }

    public static function booked(Booking $booking): void
    {
        self::send($booking->phone, "Halo {$booking->name}, booking Anda di ".config('company.name')." sudah diterima.\n\n"
            .self::statusText($booking)."\n\nCek status kapan saja: balas *STATUS {$booking->code}*");

        self::send(config('services.fonnte.admin'), "*Booking baru*\n{$booking->name} ({$booking->phone})\n\n"
            .self::statusText($booking)."\nKeluhan: {$booking->complaint}");
    }

    public static function updated(Booking $booking): bool
    {
        return self::send($booking->phone, "Halo {$booking->name}, ada update perbaikan mobil Anda.\n\n"
            .self::statusText($booking)."\n\nCek status kapan saja: balas *STATUS {$booking->code}*");
    }

    // Balasan untuk chat masuk. null = bukan perintah, biarkan admin yang membalas.
    public static function reply(string $sender, string $message): ?string
    {
        $text = strtoupper(trim($message));

        if (! preg_match('/^(?:CEK\s+)?STATUS\b\s*(.*)$/s', $text, $match)) {
            $booking = preg_match('/^[A-Z0-9]{8}$/', $text) ? Booking::where('code', $text)->first() : null;

            return $booking ? self::statusText($booking) : null;
        }

        $key = str_replace(' ', '', $match[1]);

        if ($key === '') {
            // Tanpa kode: hanya booking milik nomor pengirim.
            $own = Booking::latest('id')->limit(500)->get()
                ->filter(fn ($b) => self::number($b->phone) === self::number($sender))->take(3);

            return $own->isEmpty()
                ? 'Belum ada booking untuk nomor ini. Kirim *STATUS kode-booking* atau *STATUS plat-nomor*.'
                : $own->map(fn ($b) => self::statusText($b))->implode("\n\n");
        }

        if ($booking = Booking::where('code', $key)->first()) {
            return self::statusText($booking);
        }

        // Lewat plat: tanpa nama, telepon, kode, atau catatan.
        $rows = strlen($key) >= 4
            ? Booking::whereRaw("upper(replace(plate, ' ', '')) = ?", [$key])->orderByDesc('date')->limit(3)->get()
            : collect();

        return $rows->isEmpty()
            ? 'Data tidak ditemukan. Periksa lagi kode atau plat nomornya.'
            : "Riwayat {$key}:\n".$rows->map(fn ($b) => $b->date->format('d/m/Y').' - '.Booking::STATUSES[$b->status])->implode("\n");
    }
}
