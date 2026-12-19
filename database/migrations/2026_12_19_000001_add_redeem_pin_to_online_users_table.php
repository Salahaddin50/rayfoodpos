<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('online_users', function (Blueprint $table) {
            if (!Schema::hasColumn('online_users', 'redeem_pin_hash')) {
                $table->string('redeem_pin_hash')->nullable()->after('cashback_status');
            }
        });
    }

    public function down(): void
    {
        Schema::table('online_users', function (Blueprint $table) {
            if (Schema::hasColumn('online_users', 'redeem_pin_hash')) {
                $table->dropColumn('redeem_pin_hash');
            }
        });
    }
};
