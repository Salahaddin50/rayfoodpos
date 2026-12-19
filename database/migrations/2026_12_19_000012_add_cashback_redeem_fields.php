<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('cashbacks') && !Schema::hasColumn('cashbacks', 'min_redeem_amount')) {
            Schema::table('cashbacks', function (Blueprint $table) {
                $table->decimal('min_redeem_amount', 19, 6)->default(0)->after('cashback_percent');
            });
        }

        if (Schema::hasTable('orders') && !Schema::hasColumn('orders', 'cashback_redeemed')) {
            Schema::table('orders', function (Blueprint $table) {
                $table->decimal('cashback_redeemed', 19, 6)->default(0)->after('discount');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('cashbacks') && Schema::hasColumn('cashbacks', 'min_redeem_amount')) {
            Schema::table('cashbacks', function (Blueprint $table) {
                $table->dropColumn('min_redeem_amount');
            });
        }

        if (Schema::hasTable('orders') && Schema::hasColumn('orders', 'cashback_redeemed')) {
            Schema::table('orders', function (Blueprint $table) {
                $table->dropColumn('cashback_redeemed');
            });
        }
    }
};
