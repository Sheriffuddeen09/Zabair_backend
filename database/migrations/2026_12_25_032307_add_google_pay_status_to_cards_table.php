<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    
public function up(): void
{
    Schema::table('cards', function (Blueprint $table) {
        $table->string('google_pay_status')
            ->default('not_added');
    });
}

public function down(): void
{
    Schema::table('cards', function (Blueprint $table) {
        $table->dropColumn('google_pay_status');
    });
}
};
