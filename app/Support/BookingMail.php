<?php

namespace App\Support;

use App\Models\Booking;
use Illuminate\Support\Facades\Mail;

class BookingMail
{
    // Kirim ke admin dan pelanggan secara terpisah. Email yang gagal tidak membatalkan booking.
    public static function send(Booking $booking, string $title): bool
    {
        $sent = true;
        foreach (['admin' => config('company.admin_email'), 'pelanggan' => $booking->email] as $to => $address) {
            if (! $address) {
                continue;
            }
            $sent = rescue(function () use ($booking, $title, $to, $address) {
                Mail::send('emails.booking', ['booking' => $booking, 'title' => $title, 'admin' => $to === 'admin'],
                    fn ($m) => $m->to($address)->subject("$title - {$booking->code} | ".config('company.name')));

                return true;
            }, false) && $sent;
        }

        return $sent;
    }
}
