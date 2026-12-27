<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
   public function up(): void
{
    Schema::table('transfer_transactions', function (Blueprint $table) {
        $table->string('transaction_type')
            ->default('send_money')
            ->after('transfer_mode');
    });
}

public function down(): void
{
    Schema::table('transfer_transactions', function (Blueprint $table) {
        $table->dropColumn('transaction_type');
    });
}
};
