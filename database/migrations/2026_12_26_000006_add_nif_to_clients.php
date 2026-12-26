<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('clients', 'nif')) {
            Schema::table('clients', function (Blueprint $table) {
                $table->string('nif', 40)->nullable()->after('fonction');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('clients', 'nif')) {
            Schema::table('clients', fn (Blueprint $table) => $table->dropColumn('nif'));
        }
    }
};
