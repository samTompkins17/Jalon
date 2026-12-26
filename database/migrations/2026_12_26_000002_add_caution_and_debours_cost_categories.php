<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('couts', function (Blueprint $table) {
            $table->enum('categorie', ['transit', 'douane', 'manutention', 'transport', 'divers', 'caution', 'debours'])->default('divers')->change();
        });
    }

    public function down(): void
    {
        \Illuminate\Support\Facades\DB::table('couts')->whereIn('categorie', ['caution', 'debours'])->update(['categorie' => 'divers']);
        Schema::table('couts', function (Blueprint $table) {
            $table->enum('categorie', ['transit', 'douane', 'manutention', 'transport', 'divers'])->default('divers')->change();
        });
    }
};
