<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique();
            $table->string('name');
            $table->unsignedBigInteger('buy_price')->default(0);
            $table->unsignedBigInteger('sell_price');
            $table->unsignedInteger('stock')->default(0);
            $table->unsignedInteger('min_stock')->default(3);
            $table->timestamps();
            $table->softDeletes();
        });
        Schema::create('invoices', function (Blueprint $table) {
            $table->id();
            $table->string('number')->nullable()->unique();
            $table->date('date');
            $table->string('customer')->nullable();
            $table->string('plate')->nullable();
            $table->unsignedBigInteger('total')->default(0);
            $table->timestamp('cancelled_at')->nullable();
            $table->timestamps();
        });
        Schema::create('invoice_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('invoice_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->nullable()->constrained();
            $table->string('name');
            $table->unsignedInteger('qty');
            $table->unsignedBigInteger('price');
        });
        Schema::create('cash_entries', function (Blueprint $table) {
            $table->id();
            $table->date('date');
            $table->string('type'); // masuk | keluar
            $table->string('description');
            $table->unsignedBigInteger('amount');
            $table->foreignId('invoice_id')->nullable()->constrained()->cascadeOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cash_entries');
        Schema::dropIfExists('invoice_items');
        Schema::dropIfExists('invoices');
        Schema::dropIfExists('products');
    }
};
