
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('card_controls', function (Blueprint $table) {
            $table->id();

            $table->foreignId('card_id')
                ->unique()
                ->constrained('cards')
                ->cascadeOnDelete();

            $table->boolean('online_ecommerce')->default(true);

            $table->boolean('contactless_nfc')->default(true);

            $table->boolean('international_transactions')->default(false);

            $table->unsignedBigInteger('daily_pos_online_limit')
                ->default(100000);

            $table->unsignedBigInteger('daily_atm_limit')
                ->default(50000);

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('card_controls');
    }
};
