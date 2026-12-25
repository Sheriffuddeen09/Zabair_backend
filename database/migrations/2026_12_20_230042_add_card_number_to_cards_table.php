<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('cards', 'card_number')) {
            Schema::table('cards', function (Blueprint $table) {
                $table->text('card_number')->nullable();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('cards', 'card_number')) {
            Schema::table('cards', function (Blueprint $table) {
                $table->dropColumn('card_number');
            });
        }
    }
};