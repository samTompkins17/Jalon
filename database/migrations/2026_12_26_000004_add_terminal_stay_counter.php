<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('conteneurs', 'terminal')) {
            Schema::table('conteneurs', function (Blueprint $table) {
                $table->string('terminal')->nullable()->after('ligne_maritime');
                $table->date('date_debut_stationnement')->nullable()->after('terminal');
                $table->unsignedSmallInteger('jours_gratuits_terminal')->nullable()->after('date_debut_stationnement');
                $table->date('fin_franchise_terminal')->nullable()->after('jours_gratuits_terminal')->index();
            });
        }

        if (! Schema::hasColumn('alertes', 'compteur')) {
            Schema::table('alertes', function (Blueprint $table) {
                $table->enum('compteur', ['armateur', 'terminal'])->default('armateur')->after('conteneur_id');
            });
        }

        $indexNoms = collect(Schema::getIndexes('alertes'))->pluck('name');
        if (! $indexNoms->contains('alertes_conteneur_id_index')) {
            Schema::table('alertes', fn (Blueprint $table) => $table->index('conteneur_id', 'alertes_conteneur_id_index'));
        }

        $indexNoms = collect(Schema::getIndexes('alertes'))->pluck('name');
        if ($indexNoms->contains('alertes_conteneur_id_echeance_unique')) {
            Schema::table('alertes', function (Blueprint $table) {
            $table->dropUnique('alertes_conteneur_id_echeance_unique');
            });
        }
        if (! collect(Schema::getIndexes('alertes'))->pluck('name')->contains('alertes_conteneur_compteur_echeance_unique')) {
            Schema::table('alertes', fn (Blueprint $table) => $table->unique(['conteneur_id', 'compteur', 'echeance'], 'alertes_conteneur_compteur_echeance_unique'));
        }
    }

    public function down(): void
    {
        Schema::table('alertes', function (Blueprint $table) {
            $table->dropUnique('alertes_conteneur_compteur_echeance_unique');
            $table->dropColumn('compteur');
            $table->unique(['conteneur_id', 'echeance'], 'alertes_conteneur_id_echeance_unique');
            $table->dropIndex('alertes_conteneur_id_index');
        });

        Schema::table('conteneurs', function (Blueprint $table) {
            $table->dropColumn(['terminal', 'date_debut_stationnement', 'jours_gratuits_terminal', 'fin_franchise_terminal']);
        });
    }
};
