<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('conteneurs', function (Blueprint $table) {
            $table->dropUnique('conteneurs_numero_unique');
            $table->unique(['dossier_id', 'numero'], 'conteneurs_dossier_numero_unique');
        });
    }

    public function down(): void
    {
        Schema::table('conteneurs', function (Blueprint $table) {
            $table->dropUnique('conteneurs_dossier_numero_unique');
            $table->unique('numero', 'conteneurs_numero_unique');
        });
    }
};
