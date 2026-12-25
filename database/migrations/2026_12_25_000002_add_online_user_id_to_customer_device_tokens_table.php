<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('customer_device_tokens', 'online_user_id')) {
            Schema::table('customer_device_tokens', function (Blueprint $table) {
                $table->unsignedBigInteger('online_user_id')->nullable()->index()->after('whatsapp');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('customer_device_tokens', 'online_user_id')) {
            Schema::table('customer_device_tokens', function (Blueprint $table) {
                $table->dropColumn('online_user_id');
            });
        }
    }
};
