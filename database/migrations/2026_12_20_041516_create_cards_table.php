
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cards', function (Blueprint $table) {
            $table->id();

            $table->foreignId('user_id')
                ->constrained()
                ->cascadeOnDelete();

            // Reference supplied by your card issuer.
            $table->string('provider_card_id')->nullable()->unique();

            $table->string('cardholder_name');
            $table->string('last4', 4);
            $table->string('expiry_month', 2);
            $table->string('expiry_year', 4);

            $table->string('card_type')->default('debit');
            $table->string('brand')->nullable();
            $table->string('status')->default('active');

            $table->boolean('is_virtual')->default(true);

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cards');
    }
};
