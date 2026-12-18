<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('cashback_activities')) {
            return;
        }

        Schema::table('cashback_activities', function (Blueprint $table) {
            if (!Schema::hasColumn('cashback_activities', 'order_id')) {
                $table->unsignedBigInteger('order_id')->nullable()->after('cashback_id')->index();
            }
        });
    }

    public function down(): void
    {
        if (!Schema::hasTable('cashback_activities')) {
            return;
        }

        Schema::table('cashback_activities', function (Blueprint $table) {
            if (Schema::hasColumn('cashback_activities', 'order_id')) {
                $table->dropColumn('order_id');
            }
        });
    }
};
