<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasColumn('products', 'weight')) {
            Schema::table('products', function (Blueprint $t) {
                $t->unsignedInteger('weight')->default(300); // gram, dipakai untuk hitung ongkir
            });
        }

        Schema::table('orders', function (Blueprint $t) {
            if (!Schema::hasColumn('orders', 'destination_id')) $t->unsignedBigInteger('destination_id')->nullable();
            if (!Schema::hasColumn('orders', 'destination_label')) $t->string('destination_label', 150)->nullable();
            if (!Schema::hasColumn('orders', 'courier_service')) $t->string('courier_service', 40)->nullable();
            if (!Schema::hasColumn('orders', 'eta')) $t->string('eta', 60)->nullable();
            if (!Schema::hasColumn('orders', 'shipping_source')) $t->string('shipping_source', 20)->nullable();
            if (!Schema::hasColumn('orders', 'weight')) $t->unsignedInteger('weight')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $t) {
            foreach (['destination_id', 'destination_label', 'courier_service', 'eta', 'shipping_source', 'weight'] as $c) {
                if (Schema::hasColumn('orders', $c)) $t->dropColumn($c);
            }
        });

        if (Schema::hasColumn('products', 'weight')) {
            Schema::table('products', fn (Blueprint $t) => $t->dropColumn('weight'));
        }
    }
};
