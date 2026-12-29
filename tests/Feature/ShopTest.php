<?php

use App\Models\CashEntry;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('melindungi panel admin', function () {
    $this->get('/admin')->assertRedirect('/login');
});

it('membuat nota, mengubah stok dan kas, lalu membatalkannya', function () {
    $this->actingAs(User::factory()->create());
    $product = Product::create(['code' => 'OLI', 'name' => 'Oli', 'buy_price' => 40000, 'sell_price' => 55000, 'stock' => 5]);

    $this->post('/admin/invoices', ['items' => [['product_id' => $product->id, 'qty' => 2]]])->assertRedirect();
    expect($product->fresh()->stock)->toBe(3)->and((int) CashEntry::sum('amount'))->toBe(110000);

    $this->post('/admin/invoices', ['items' => [['product_id' => $product->id, 'qty' => 9]]])->assertSessionHasErrors('items');
    expect($product->fresh()->stock)->toBe(3);

    foreach (['/admin', '/admin/invoices', '/admin/invoices/create', '/admin/invoices/1', '/admin/products', '/admin/products/1/edit', '/admin/cash'] as $url) {
        $this->get($url)->assertOk();
    }

    $this->post('/admin/invoices/1/cancel');
    $this->post('/admin/invoices/1/cancel');
    expect($product->fresh()->stock)->toBe(5)->and(CashEntry::count())->toBe(0);
});

it('menerima booking, memberi nomor antrean, dan menampilkan status', function () {
    $data = ['date' => today()->toDateString(), 'name' => 'Made', 'phone' => '0812', 'plate' => 'DK 1', 'motor' => 'Vario', 'complaint' => 'Rem'];
    $this->post('/booking', $data)->assertRedirect();
    $this->post('/booking', $data)->assertRedirect();
    expect(\App\Models\Booking::pluck('queue')->all())->toBe([1, 2]);

    $booking = \App\Models\Booking::first();
    $this->actingAs(User::factory()->create())->put("/admin/bookings/{$booking->id}", ['status' => 'selesai'])->assertRedirect();
    $this->get("/status?code={$booking->code}")->assertSee('Selesai, siap diambil');
    $this->get('/booking')->assertOk();
    $this->get('/admin/bookings')->assertOk();
    CashEntry::create(['date' => today(), 'type' => 'masuk', 'description' => 'Tes', 'amount' => 1000]);
    $this->get('/admin')->assertOk();
    $this->get('/admin/cash')->assertOk()->assertSee('Saldo akhir');
    $this->get('/admin/cash/export')->assertOk();
});

it('menghitung laba kotor dan bersih', function () {
    $this->actingAs(User::factory()->create());
    $product = Product::create(['code' => 'BAN', 'name' => 'Ban', 'buy_price' => 100000, 'sell_price' => 150000, 'stock' => 3]);
    $this->post('/admin/invoices', ['items' => [['product_id' => $product->id, 'qty' => 2]]]);
    CashEntry::create(['date' => today(), 'type' => 'keluar', 'description' => 'Listrik', 'amount' => 30000]);

    $profit = \App\Support\Profit::between(today(), today());
    expect($profit['gross'])->toBe(100000)->and($profit['net'])->toBe(70000);
    $this->get('/admin')->assertSee('Peringatan stok')->assertSee('Laba bersih');
    $this->get('/admin/cash')->assertSee('Laba kotor');
    $this->get('/admin/invoices/create')->assertOk();
    $this->get('/')->assertOk()->assertSee('Antrean hari ini')->assertDontSee('marquee');
});

it('menampilkan tahapan dan estimasi di cek status', function () {
    $booking = \App\Models\Booking::create(['code' => 'ABC12345', 'date' => today(), 'queue' => 1, 'name' => 'Made', 'phone' => '0812', 'plate' => 'DK 1', 'motor' => 'Avanza', 'complaint' => 'AC']);
    $this->actingAs(User::factory()->create())->put("/admin/bookings/{$booking->id}", ['status' => 'dicek', 'estimate' => '2 jam'])->assertSessionHasNoErrors();
    $this->get('/status?code=ABC12345')->assertOk()->assertSee('Pengecekan')->assertSee('2 jam');
    $this->get('/admin/bookings')->assertSee('2 jam');
});

it('menampilkan artikel tips', function () {
    $this->get('/')->assertOk()->assertSee('Tips perawatan mobil');
    foreach (array_keys(config('articles')) as $slug) {
        $this->get("/tips/$slug")->assertOk();
    }
    $this->get('/tips/tidak-ada')->assertNotFound();
});
