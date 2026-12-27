<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
{
    Schema::create('account_histories', function (Blueprint $table) {
        $table->id();
        $table->foreignId('user_id')->constrained()->cascadeOnDelete();
        $table->foreignId('account_id')->constrained()->cascadeOnDelete();
        $table->string('type'); // credit
        $table->string('category'); // add_money
        $table->string('title');
        $table->string('description')->nullable();
        $table->decimal('amount', 15, 2);
        $table->string('currency', 3)->default('INR');
        $table->string('reference')->unique();
        $table->string('status')->default('completed');
        $table->timestamps();

        $table->index(['user_id', 'created_at']);
    });
}

public function down(): void
{
    Schema::dropIfExists('account_histories');
}
};
