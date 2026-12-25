
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('username')->nullable()->unique();
            $table->string('mobile', 30)->nullable()->unique();
            $table->date('date_of_birth')->nullable();
            $table->string('account_type', 100)->nullable();
            $table->string('reference_number')->nullable()->unique();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['username']);
            $table->dropUnique(['mobile']);
            $table->dropUnique(['reference_number']);

            $table->dropColumn([
                'username',
                'mobile',
                'date_of_birth',
                'account_type',
                'reference_number',
            ]);
        });
    }
};
