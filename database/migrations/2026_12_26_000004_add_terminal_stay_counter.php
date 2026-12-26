<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('conteneurs', function (Blueprint $table) {
            $table->string('terminal')->nullable()->after('ligne_maritime');
            $table->date('date_debut_stationnement')->nullable()->after('terminal');
            $table->unsignedSmallInteger('jours_gratuits_terminal')->nullable()->after('date_debut_stationnement');
            $table->date('fin_franchise_terminal')->nullable()->after('jours_gratuits_terminal')->index();
        });

        Schema::table('alertes', function (Blueprint $table) {
            $table->enum('compteur', ['armateur', 'terminal'])->default('armateur')->after('conteneur_id');
            $table->dropUnique('alertes_conteneur_id_echeance_unique');
            $table->unique(['conteneur_id', 'compteur', 'echeance'], 'alertes_conteneur_compteur_echeance_unique');
        });
    }

    public function down(): void
    {
        Schema::table('alertes', function (Blueprint $table) {
            $table->dropUnique('alertes_conteneur_compteur_echeance_unique');
            $table->dropColumn('compteur');
            $table->unique(['conteneur_id', 'echeance'], 'alertes_conteneur_id_echeance_unique');
        });

        Schema::table('conteneurs', function (Blueprint $table) {
            $table->dropColumn(['terminal', 'date_debut_stationnement', 'jours_gratuits_terminal', 'fin_franchise_terminal']);
        });
    }
};
