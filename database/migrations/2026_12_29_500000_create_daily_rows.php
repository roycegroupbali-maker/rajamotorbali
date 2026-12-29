<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('daily_rows', function (Blueprint $t) {
            $t->id();
            $t->date('date')->index();
            $t->string('section', 10);
            $t->string('name');
            $t->string('shop')->nullable();
            $t->unsignedInteger('qty')->nullable();
            foreach (['jasa', 'part', 'oli', 'ban', 'aki', 'bank', 'amount'] as $column) {
                $t->unsignedBigInteger($column)->default(0);
            }
            $t->timestamps();
        });
        Schema::table('cash_entries', fn (Blueprint $t) => $t->unsignedBigInteger('daily_row_id')->nullable()->index());
    }

    public function down(): void
    {
        Schema::table('cash_entries', function (Blueprint $t) {
            $t->dropIndex(['daily_row_id']);
            $t->dropColumn('daily_row_id');
        });
        Schema::dropIfExists('daily_rows');
    }
};
