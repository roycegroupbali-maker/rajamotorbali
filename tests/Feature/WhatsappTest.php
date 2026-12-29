<?php

use App\Models\Booking;
use Illuminate\Support\Facades\Http;

beforeEach(function () {
    config(['services.fonnte.token' => 'tes', 'services.fonnte.webhook_secret' => 'rahasia']);
    Http::fake(['api.fonnte.com/*' => Http::response(['status' => true])]);
    Booking::create(['code' => 'ABC12345', 'date' => today(), 'queue' => 1, 'name' => 'Made', 'phone' => '0812-111', 'plate' => 'DK 1 AB', 'motor' => 'Avanza', 'complaint' => 'AC']);
});

it('membalas cek status dari WhatsApp', function () {
    $this->post('/wa/webhook/rahasia', ['sender' => '62812111', 'message' => 'status'])->assertNoContent();

    Http::assertSent(fn ($r) => $r['target'] === '62812111' && str_contains($r['message'], 'ABC12345'));
});

it('diam untuk chat biasa dan menolak rahasia yang salah', function () {
    $this->post('/wa/webhook/rahasia', ['sender' => '62812111', 'message' => 'halo'])->assertNoContent();
    $this->post('/wa/webhook/salah', ['sender' => '62812111', 'message' => 'status'])->assertNotFound();

    Http::assertNothingSent();
});
