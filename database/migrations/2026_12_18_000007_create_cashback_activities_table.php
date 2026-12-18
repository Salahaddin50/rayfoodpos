<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('cashback_activities')) {
            return;
        }

        Schema::create('cashback_activities', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('online_user_id')->index();
            $table->unsignedBigInteger('cashback_id')->nullable()->index();
            $table->unsignedBigInteger('branch_id')->nullable()->index();
            $table->string('type', 32); // join, adjust, reset, activate, deactivate, remove, earn, redeem
            $table->decimal('amount', 19, 6)->default(0); // signed delta
            $table->decimal('balance_before', 19, 6)->default(0);
            $table->decimal('balance_after', 19, 6)->default(0);
            $table->string('source', 32)->default('system'); // admin, customer, system
            $table->unsignedBigInteger('created_by')->nullable();
            $table->string('note')->nullable();
            $table->timestamps();

            $table->foreign('online_user_id')->references('id')->on('online_users')->cascadeOnDelete();
            $table->foreign('cashback_id')->references('id')->on('cashbacks')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cashback_activities');
    }
};
