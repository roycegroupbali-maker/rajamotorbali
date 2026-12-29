<?php

namespace App\Http\Controllers;

use App\Support\Whatsapp;
use Illuminate\Http\Request;

class WhatsappController extends Controller
{
    public function __invoke(Request $request, string $secret)
    {
        $expected = (string) config('services.fonnte.webhook_secret');
        abort_unless($expected !== '' && hash_equals($expected, $secret), 404);

        $sender = (string) $request->input('sender');

        // Abaikan pesan grup.
        if ($sender !== '' && ! $request->filled('member') && ! str_contains($sender, '@g.us')) {
            $reply = Whatsapp::reply($sender, (string) $request->input('message'));
            if ($reply !== null) {
                Whatsapp::send($sender, $reply);
            }
        }

        return response()->noContent();
    }
}
