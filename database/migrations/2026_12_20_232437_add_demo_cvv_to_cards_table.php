
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('cards', 'demo_cvv')) {
            Schema::table('cards', function (Blueprint $table) {
                $table->text('demo_cvv')->nullable();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('cards', 'demo_cvv')) {
            Schema::table('cards', function (Blueprint $table) {
                $table->dropColumn('demo_cvv');
            });
        }
    }
};
