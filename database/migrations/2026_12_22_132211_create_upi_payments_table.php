<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('upi_payments', function (Blueprint $table) {
            $table->id();

            $table->foreignId('user_id')
                ->constrained()
                ->cascadeOnDelete();

            $table->foreignId('account_id')
                ->nullable()
                ->constrained()
                ->nullOnDelete();

            $table->string('recipient', 150);
            $table->decimal('amount', 15, 2);
            $table->string('currency', 3)->default('INR');
            $table->string('message', 255)->nullable();

            $table->string('reference')->unique();
            $table->string('provider_reference')->nullable();

            $table->string('payment_mode')->default('UPI');
            $table->string('status')->default('under_processing');

            $table->timestamp('completed_at')->nullable();

            $table->timestamps();

            $table->index(['user_id', 'created_at']);
            $table->index(['status', 'reference']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('upi_payments');
    }
};