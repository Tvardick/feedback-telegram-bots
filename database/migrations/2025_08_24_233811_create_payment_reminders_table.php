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
        Schema::create('payment_reminders', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('user_id');
            $table->boolean('enabled')->default(false);

            // Дані з API
            $table->string('internet_tariff_name')->nullable();
            $table->decimal('internet_tariff_cost', 10, 2)->nullable();
            $table->string('additional_tariff_name')->nullable();
            $table->decimal('additional_tariff_cost', 10, 2)->nullable();
            $table->decimal('total_monthly_cost', 10, 2)->nullable();
            $table->date('next_charge_date')->nullable();

            // Система нагадувань
            $table->date('last_reminder_sent')->nullable();
            $table->enum('last_reminder_type', ['3_days', '1_day'])->nullable();
            $table->decimal('last_balance_check', 10, 2)->nullable();
            $table->timestamp('billing_data_updated_at')->nullable();

            $table->timestamps();

            // Foreign key and indexes
            $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');
            $table->index(['enabled', 'next_charge_date']);
            $table->index(['enabled', 'next_charge_date', 'last_reminder_sent']);
            $table->index(['billing_data_updated_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('payment_reminders');
    }
};
