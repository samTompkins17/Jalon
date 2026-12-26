<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('facture_lignes', function (Blueprint $table) {
            $table->decimal('tva_taux', 5, 2)->default(0)->after('montant');
        });

        DB::table('facture_lignes')->orderBy('id')->chunkById(250, function ($lignes): void {
            $tauxParFacture = DB::table('factures')
                ->whereIn('id', $lignes->pluck('facture_id')->unique())
                ->pluck('tva_taux', 'id');

            foreach ($lignes as $ligne) {
                DB::table('facture_lignes')->where('id', $ligne->id)
                    ->update(['tva_taux' => $tauxParFacture[$ligne->facture_id] ?? 0]);
            }
        });
    }

    public function down(): void
    {
        Schema::table('facture_lignes', fn (Blueprint $table) => $table->dropColumn('tva_taux'));
    }
};
