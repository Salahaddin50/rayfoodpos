<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('campaigns') && !Schema::hasColumn('campaigns', 'free_item_variation_id')) {
            Schema::table('campaigns', function (Blueprint $table) {
                $table->unsignedBigInteger('free_item_variation_id')->nullable()->after('free_item_id');
                $table->foreign('free_item_variation_id')
                    ->references('id')
                    ->on('item_variations')
                    ->nullOnDelete();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('campaigns') && Schema::hasColumn('campaigns', 'free_item_variation_id')) {
            Schema::table('campaigns', function (Blueprint $table) {
                $table->dropForeign(['free_item_variation_id']);
                $table->dropColumn('free_item_variation_id');
            });
        }
    }
};
