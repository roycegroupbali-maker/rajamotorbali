<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('invoices', fn (Blueprint $t) => $t->unsignedBigInteger('service_fee')->default(0));
        Schema::table('cash_entries', fn (Blueprint $t) => $t->string('account')->nullable());
        Schema::create('employees', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('position')->nullable();
            $t->unsignedBigInteger('salary');
            $t->boolean('active')->default(true);
            $t->timestamps();
        });
        Schema::create('payrolls', function (Blueprint $t) {
            $t->id();
            $t->foreignId('employee_id')->constrained();
            $t->string('month', 7);
            $t->unsignedBigInteger('base');
            $t->unsignedBigInteger('bonus')->default(0);
            $t->unsignedBigInteger('deduction')->default(0);
            $t->foreignId('cash_entry_id')->constrained()->cascadeOnDelete();
            $t->timestamps();
            $t->unique(['employee_id', 'month']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payrolls');
        Schema::dropIfExists('employees');
        Schema::table('cash_entries', fn (Blueprint $t) => $t->dropColumn('account'));
        Schema::table('invoices', fn (Blueprint $t) => $t->dropColumn('service_fee'));
    }
};
