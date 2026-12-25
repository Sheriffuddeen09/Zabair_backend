<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mobile_recharges', function (Blueprint $table) {
            $table->id();

            $table->foreignId('user_id')
                ->constrained()
                ->cascadeOnDelete();

            $table->foreignId('account_id')
                ->constrained()
                ->cascadeOnDelete();

            $table->string('phone_number', 15);
            $table->string('operator');
            $table->string('operator_name');
            $table->string('plan_id');

            $table->decimal('amount', 15, 2);
            $table->string('currency', 3)->default('NGN');

            $table->string('reference')->unique();

            $table->string('payment_mode')->default('Instant');
            $table->string('status')->default('completed');

            $table->timestamps();

            $table->index(['user_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mobile_recharges');
    }
};