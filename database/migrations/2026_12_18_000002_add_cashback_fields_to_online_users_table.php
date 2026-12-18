<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('online_users', function (Blueprint $table) {
            if (!Schema::hasColumn('online_users', 'cashback_id')) {
                $table->unsignedBigInteger('cashback_id')->nullable()->after('campaign_manual_order_count');
            }
            if (!Schema::hasColumn('online_users', 'cashback_balance')) {
                $table->decimal('cashback_balance', 19, 6)->default(0)->after('cashback_id');
            }
            if (!Schema::hasColumn('online_users', 'cashback_joined_at')) {
                $table->dateTime('cashback_joined_at')->nullable()->after('cashback_balance');
            }
            if (!Schema::hasColumn('online_users', 'cashback_status')) {
                // 5 = active enrolled, 10 = inactive/paused, null = not enrolled
                $table->tinyInteger('cashback_status')->nullable()->after('cashback_joined_at');
            }
        });
    }

    public function down(): void
    {
        Schema::table('online_users', function (Blueprint $table) {
            foreach (['cashback_status', 'cashback_joined_at', 'cashback_balance', 'cashback_id'] as $column) {
                if (Schema::hasColumn('online_users', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
