<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('campaign_activities')) {
            return;
        }

        Schema::create('campaign_activities', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('online_user_id')->index();
            $table->unsignedBigInteger('campaign_id')->nullable()->index();
            $table->unsignedBigInteger('order_id')->nullable()->index();
            $table->unsignedBigInteger('branch_id')->nullable()->index();
            $table->string('type', 32); // join, adjust, reset, remove, complete, order
            $table->integer('order_count_before')->nullable();
            $table->integer('order_count_after')->nullable();
            $table->string('source', 32)->default('system'); // admin, customer, system
            $table->unsignedBigInteger('created_by')->nullable();
            $table->string('note')->nullable();
            $table->timestamps();

            $table->foreign('online_user_id')->references('id')->on('online_users')->cascadeOnDelete();
            $table->foreign('campaign_id')->references('id')->on('campaigns')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('campaign_activities');
    }
};
