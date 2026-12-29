<?php

namespace Database\Seeders;

use App\Models\DocumentRequisRegime;
use App\Models\Regime;
use App\Models\RegimeFranchise;
use Illuminate\Database\Seeder;

class RegimeSeeder extends Seeder
{
    public function run(): void
    {
        $regimes = [
            [
                'code' => 'C100',
                'nom' => 'Consommation directe',
                'description' => 'Mise à la consommation immédiate des marchandises destinées au marché togolais.',
                'ordre' => 1,
            ],
            [
                'code' => 'T1',
                'nom' => 'Transit',
                'description' => 'Marchandises en transit vers un pays de l\'hinterland (Burkina, Niger, Mali).',
                'ordre' => 2,
            ],
            [
                'code' => 'RX',
                'nom' => 'Réexportation',
                'description' => 'Marchandises réexportées après passage portuaire.',
                'ordre' => 3,
            ],
            [
                'code' => 'EN',
                'nom' => 'Entrepôt',
                'description' => 'Stockage sous douane en entrepôt agréé.',
                'ordre' => 4,
            ],
        ];

        $documentsParRegime = [
            'C100' => [
                ['libelle' => 'Facture commerciale', 'obligatoire' => true],
                ['libelle' => 'Certificat d\'origine', 'obligatoire' => false],
                ['libelle' => 'Liste de colisage', 'obligatoire' => true],
                ['libelle' => 'Connaissement (B/L)', 'obligatoire' => true],
                ['libelle' => 'Déclaration d\'importation', 'obligatoire' => false],
                ['libelle' => 'Attestation ECTN / BESC', 'obligatoire' => true],
            ],
            'T1' => [
                ['libelle' => 'Facture commerciale', 'obligatoire' => true],
                ['libelle' => 'Certificat d\'origine', 'obligatoire' => false],
                ['libelle' => 'Liste de colisage', 'obligatoire' => true],
                ['libelle' => 'Connaissement (B/L)', 'obligatoire' => true],
                ['libelle' => 'Déclaration de transit', 'obligatoire' => true],
                ['libelle' => 'Attestation ECTN / BESC', 'obligatoire' => true],
            ],
            'RX' => [
                ['libelle' => 'Facture commerciale', 'obligatoire' => true],
                ['libelle' => 'Certificat d\'origine', 'obligatoire' => false],
                ['libelle' => 'Liste de colisage', 'obligatoire' => true],
                ['libelle' => 'Connaissement (B/L)', 'obligatoire' => true],
                ['libelle' => 'Déclaration de réexportation', 'obligatoire' => true],
                ['libelle' => 'Attestation ECTN / BESC', 'obligatoire' => false],
            ],
            'EN' => [
                ['libelle' => 'Facture commerciale', 'obligatoire' => true],
                ['libelle' => 'Certificat d\'origine', 'obligatoire' => false],
                ['libelle' => 'Liste de colisage', 'obligatoire' => true],
                ['libelle' => 'Connaissement (B/L)', 'obligatoire' => true],
                ['libelle' => 'Déclaration de mise en entrepôt', 'obligatoire' => true],
                ['libelle' => 'Attestation ECTN / BESC', 'obligatoire' => true],
            ],
        ];

        foreach ($regimes as $donnees) {
            $regime = Regime::firstOrCreate(['code' => $donnees['code']], $donnees);

            $aDejaUneListe = DocumentRequisRegime::where('regime_id', $regime->id)->exists();
            if ($regime->wasRecentlyCreated || ! $aDejaUneListe) {
                foreach ($documentsParRegime[$regime->code] as $index => $document) {
                    DocumentRequisRegime::firstOrCreate(
                        ['regime_id' => $regime->id, 'libelle' => $document['libelle']],
                        ['obligatoire' => $document['obligatoire'], 'ordre' => $index + 1]
                    );
                }
            }

            // Délai de franchise par ligne maritime (4 jours par défaut, comme la maquette).
            foreach (['MSC' => 4, 'Maersk' => 5, 'CMA CGM' => 4, 'Hapag-Lloyd' => 6, '*' => 4] as $ligne => $jours) {
                RegimeFranchise::firstOrCreate(
                    ['regime_id' => $regime->id, 'ligne_maritime' => $ligne],
                    ['jours' => $jours]
                );
            }
        }
    }
}
