<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const TEXT = ['phone', 'address', 'car_model', 'chassis_no', 'engine_no', 'mileage', 'fuel', 'finish_at', 'complaint', 'work_order'];

    public function up(): void
    {
        Schema::table('invoices', function (Blueprint $t) {
            foreach (self::TEXT as $column) {
                $t->text($column)->nullable();
            }
            $t->unsignedBigInteger('discount')->default(0);
            $t->decimal('tax_percent', 5, 2)->default(0);
            $t->unsignedBigInteger('tax')->default(0);
        });
        Schema::table('invoice_items', function (Blueprint $t) {
            $t->string('code')->nullable();
            $t->string('kind', 10)->nullable();
            $t->unsignedBigInteger('service')->default(0);
        });
    }

    public function down(): void
    {
        Schema::table('invoices', fn (Blueprint $t) => $t->dropColumn([...self::TEXT, 'discount', 'tax_percent', 'tax']));
        Schema::table('invoice_items', fn (Blueprint $t) => $t->dropColumn(['code', 'kind', 'service']));
    }
};
