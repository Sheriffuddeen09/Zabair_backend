<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('beneficiaries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('beneficiary_name');
            $table->string('account_number', 20);
            $table->string('ifsc_code', 11);
            $table->string('bank_name')->nullable();
            $table->timestamps();

            $table->unique(
                ['user_id', 'account_number', 'ifsc_code'],
                'beneficiary_owner_account_ifsc_unique'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('beneficiaries');
    }
};