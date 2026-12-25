<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('accounts', function (Blueprint $table) {
            $table->id();

            $table->foreignId('user_id')
                ->unique()
                ->constrained()
                ->cascadeOnDelete();

            $table->string('account_number', 20)->unique();
            $table->string('account_type')->default('Savings Advantage');

            // Store money as a decimal or, preferably, integer minor units.
            $table->decimal('balance', 15, 2)->default(0);
            $table->string('currency', 3)->default('NGN');

            $table->string('status')->default('active');

            // Prototype-only card details. Never use for real payment cards.
            $table->string('demo_card_number', 19)->nullable();
            $table->string('demo_cvv', 3)->nullable();
            $table->string('demo_card_expiry', 5)->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('accounts');
    }
};