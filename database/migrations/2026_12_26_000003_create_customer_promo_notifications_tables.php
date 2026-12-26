<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('customer_promo_notifications', function (Blueprint $table) {
            $table->id();
            $table->string('title', 120);
            $table->string('description', 500);
            $table->string('url', 255)->nullable();
            $table->timestamps();
        });

        Schema::create('customer_promo_notification_reads', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('customer_promo_notification_id');
            $table->string('whatsapp', 32);
            $table->timestamp('read_at');
            $table->unique(['customer_promo_notification_id', 'whatsapp'], 'promo_notification_read_unique');
            $table->index('whatsapp');
            $table->foreign('customer_promo_notification_id', 'promo_notification_read_fk')
                ->references('id')
                ->on('customer_promo_notifications')
                ->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('customer_promo_notification_reads');
        Schema::dropIfExists('customer_promo_notifications');
    }
};
