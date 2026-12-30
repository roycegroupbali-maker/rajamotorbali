<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('daily_rows', function (Blueprint $t) {
            $t->string('source', 10)->nullable();
            $t->unsignedBigInteger('product_id')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('daily_rows', fn (Blueprint $t) => $t->dropColumn(['source', 'product_id']));
    }
};
