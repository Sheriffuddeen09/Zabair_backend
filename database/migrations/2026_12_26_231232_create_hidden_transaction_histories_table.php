<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
{
    Schema::create('hidden_transaction_histories', function (Blueprint $table) {
        $table->id();
        $table->foreignId('user_id')->constrained()->cascadeOnDelete();
        $table->string('source_type');
        $table->unsignedBigInteger('source_id');
        $table->timestamps();

        $table->unique([
            'user_id',
            'source_type',
            'source_id',
        ]);
    });
}

public function down(): void
{
    Schema::dropIfExists('hidden_transaction_histories');
}
};
