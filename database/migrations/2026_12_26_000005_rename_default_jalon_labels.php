<?php

use App\Models\JalonConfig;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private array $noms = [
        2 => ['Documents transmis', 'Documents reçus'],
        6 => ['Inspection', 'Contrôle douanier'],
        7 => ['Droits à payer', 'Droits acquittés'],
        8 => ['BAE', 'Bon à enlever (BAE)'],
        9 => ['Livré', 'Livré et vide restitué'],
    ];

    public function up(): void
    {
        foreach ($this->noms as $ordre => [$ancien, $nouveau]) {
            DB::table('jalons_config')
                ->where('ordre', $ordre)
                ->where('nom', $ancien)
                ->update(['nom' => $nouveau]);
        }

        JalonConfig::oublierCache();
    }

    public function down(): void
    {
        foreach ($this->noms as $ordre => [$ancien, $nouveau]) {
            DB::table('jalons_config')
                ->where('ordre', $ordre)
                ->where('nom', $nouveau)
                ->update(['nom' => $ancien]);
        }

        JalonConfig::oublierCache();
    }
};
