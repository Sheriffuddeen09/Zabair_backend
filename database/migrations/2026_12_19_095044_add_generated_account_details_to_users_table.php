<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('customer_id', 8)->nullable()->unique();
            $table->string('account_number', 14)->nullable()->unique();
            $table->string('ifsc_code', 20)->nullable();
            $table->string('account_status', 20)
                ->default('active');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['customer_id']);
            $table->dropUnique(['account_number']);

            $table->dropColumn([
                'customer_id',
                'account_number',
                'ifsc_code',
                'account_status',
            ]);
        });
    }
};
