<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('enrollment_id')->constrained('enrollments')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('event_id')->constrained('events')->cascadeOnDelete();

            $table->string('order_id', 64)->unique();
            $table->unsignedInteger('base_amount');
            $table->unsignedInteger('service_fee')->default(0);
            $table->unsignedInteger('amount');
            $table->string('status', 32)->default('pending')->index();

            $table->string('payment_type', 64)->nullable();
            $table->string('midtrans_transaction_id', 128)->nullable()->index();
            $table->string('snap_token', 255)->nullable();
            $table->string('snap_redirect_url', 512)->nullable();

            $table->timestamp('expires_at')->index();
            $table->timestamp('paid_at')->nullable();
            $table->timestamp('last_notification_at')->nullable();
            $table->json('raw_notification')->nullable();

            $table->timestamps();

            $table->index(['user_id', 'status']);
            $table->index(['event_id', 'status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('payments');
    }
};
