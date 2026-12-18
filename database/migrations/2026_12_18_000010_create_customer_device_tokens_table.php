<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('customer_device_tokens', function (Blueprint $table) {
            $table->id();
            $table->string('token', 512)->unique();
            $table->unsignedBigInteger('branch_id')->nullable()->index();
            $table->string('whatsapp', 32)->nullable()->index();
            $table->string('platform', 32)->nullable();
            $table->string('user_agent', 512)->nullable();
            $table->timestamp('last_seen_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('customer_device_tokens');
    }
};
