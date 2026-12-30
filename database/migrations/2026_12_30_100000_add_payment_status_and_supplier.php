<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('invoices', fn (Blueprint $t) => $t->date('paid_at')->nullable());
        // Nota lama sudah tercatat sebagai pemasukan, jadi dianggap lunas.
        DB::table('invoices')->update(['paid_at' => DB::raw('date')]);
        Schema::table('products', function (Blueprint $t) {
            $t->string('supplier')->nullable();
            $t->string('supplier_phone', 30)->nullable();
            $t->string('supplier_origin')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('invoices', fn (Blueprint $t) => $t->dropColumn('paid_at'));
        Schema::table('products', fn (Blueprint $t) => $t->dropColumn(['supplier', 'supplier_phone', 'supplier_origin']));
    }
};
