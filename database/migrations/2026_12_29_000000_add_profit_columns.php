<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('invoice_items', fn (Blueprint $table) => $table->unsignedBigInteger('cost')->default(0));
        Schema::table('invoices', function (Blueprint $table) {
            $table->string('payment')->default('Tunai');
            $table->string('mechanic')->nullable();
        });
        Schema::table('cash_entries', fn (Blueprint $table) => $table->string('category')->default('operasional'));

        // Data lama: modal diperkirakan dari harga beli sekarang.
        DB::statement('update invoice_items set cost = coalesce((select buy_price from products where products.id = invoice_items.product_id), 0)');
        DB::table('cash_entries')->where('description', 'like', 'Beli stok %')->update(['category' => 'stok']);
    }

    public function down(): void
    {
        Schema::table('invoice_items', fn (Blueprint $table) => $table->dropColumn('cost'));
        Schema::table('invoices', fn (Blueprint $table) => $table->dropColumn(['payment', 'mechanic']));
        Schema::table('cash_entries', fn (Blueprint $table) => $table->dropColumn('category'));
    }
};
