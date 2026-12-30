<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\BookingController;
use App\Http\Controllers\CashController;
use App\Http\Controllers\InvoiceController;
use App\Http\Controllers\ProductController;
use Illuminate\Support\Facades\Route;

Route::view('/', 'welcome');
foreach (['layanan', 'portofolio', 'tentang', 'tips', 'lokasi'] as $page) {
    Route::view("/$page", "pages.$page");
}
Route::get('/tips/{slug}', function (string $slug) {
    $article = config('articles')[$slug] ?? abort(404);

    return view('article', ['article' => $article]);
})->name('article');
Route::view('/booking', 'booking')->name('booking');
Route::post('/booking', [BookingController::class, 'store'])->middleware('throttle:5,1');
Route::get('/status', [BookingController::class, 'status'])->name('status')->middleware('throttle:20,1');

Route::post('/wa/webhook/{secret}', \App\Http\Controllers\WhatsappController::class)->middleware('throttle:60,1');

Route::middleware('guest')->group(function () {
    Route::view('/login', 'login')->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:5,1');
});

Route::middleware('auth')->prefix('admin')->group(function () {
    Route::get('/', [CashController::class, 'dashboard'])->name('dashboard');
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::put('/password', [AuthController::class, 'password'])->name('password');

    Route::get('products/export', [ProductController::class, 'export'])->name('products.export');
    Route::get('products/labels', [ProductController::class, 'labels'])->name('products.labels');
    Route::resource('products', ProductController::class)->except(['show', 'create']);
    Route::post('products/{product}/restock', [ProductController::class, 'restock'])->name('products.restock');

    Route::get('invoices/export', [InvoiceController::class, 'export'])->name('invoices.export');
    Route::get('bookings/export', [BookingController::class, 'export'])->name('bookings.export');
    Route::resource('invoices', InvoiceController::class)->only(['index', 'create', 'store', 'show', 'edit']);
    Route::put('invoices/{invoice}', [InvoiceController::class, 'update'])->name('invoices.update')->middleware('throttle:10,1');
    Route::delete('invoices/{invoice}', [InvoiceController::class, 'destroy'])->name('invoices.destroy')->middleware('throttle:10,1');
    Route::post('invoices/{invoice}/pay', [InvoiceController::class, 'pay'])->name('invoices.pay')->middleware('throttle:20,1');
    Route::post('invoices/{invoice}/cancel', [InvoiceController::class, 'cancel'])->name('invoices.cancel')->middleware('throttle:10,1');

    Route::controller(\App\Http\Controllers\WebsiteController::class)->prefix('website/{section}')->group(function () {
        Route::get('/', 'show')->name('website');
        Route::post('/', 'save');
        Route::delete('/', 'destroy');
    });
    Route::resource('bookings', BookingController::class)->only(['index', 'update', 'destroy']);
    Route::get('sales', \App\Http\Controllers\SalesReportController::class)->name('sales.index');
    Route::controller(\App\Http\Controllers\FinanceController::class)->group(function () {
        Route::get('finance', 'report')->name('finance.index');
        Route::get('finance/export', 'export')->name('finance.export');
        Route::get('expenses', 'expenses')->name('expenses.index');
        Route::post('expenses', 'storeExpense')->name('expenses.store');
        Route::get('payroll', 'payroll')->name('payroll.index');
        Route::post('employees', 'storeEmployee')->name('employees.store');
        Route::put('employees/{employee}', 'updateEmployee')->name('employees.update');
        Route::post('employees/{employee}/pay', 'pay')->name('employees.pay');
    });
    Route::controller(\App\Http\Controllers\RekapController::class)->prefix('rekap')->name('rekap.')->group(function () {
        Route::get('/', 'daily')->name('daily');
        Route::get('bulanan', 'monthly')->name('monthly');
        Route::get('export', 'export')->name('export');
        Route::post('/', 'store')->name('store');
        Route::delete('{row}', 'destroy')->name('destroy');
    });
    Route::get('cash/export', [CashController::class, 'export'])->name('cash.export');
    Route::resource('cash', CashController::class)->only(['index', 'store', 'destroy']);
});
