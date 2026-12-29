<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private const ANCIEN_DEFAUT = [
        ['libelle' => 'Facture commerciale', 'obligatoire' => true],
        ['libelle' => 'Certificat d\'origine', 'obligatoire' => true],
        ['libelle' => 'Liste de colisage', 'obligatoire' => true],
        ['libelle' => 'Connaissement (B/L)', 'obligatoire' => true],
        ['libelle' => 'Déclaration d\'importation', 'obligatoire' => true],
        ['libelle' => 'Attestation ECTN / BESC', 'obligatoire' => true],
    ];

    private const NOUVEAUX_DEFAUTS = [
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

    public function up(): void
    {
        foreach (DB::table('regimes')->get(['id', 'code']) as $regime) {
            $nouvelleListe = self::NOUVEAUX_DEFAUTS[$regime->code] ?? null;
            if ($nouvelleListe === null) {
                continue;
            }

            $documents = $this->documentsDansOrdre($regime->id);
            if (! $this->correspondA($documents, self::ANCIEN_DEFAUT)) {
                continue;
            }

            $this->remplacer($documents, $nouvelleListe);
        }
    }

    public function down(): void
    {
        foreach (DB::table('regimes')->get(['id', 'code']) as $regime) {
            $ancienneListe = self::NOUVEAUX_DEFAUTS[$regime->code] ?? null;
            if ($ancienneListe === null) {
                continue;
            }

            $documents = $this->documentsDansOrdre($regime->id);
            if (! $this->correspondA($documents, $ancienneListe)) {
                continue;
            }

            $this->remplacer($documents, self::ANCIEN_DEFAUT);
        }
    }

    private function documentsDansOrdre(int $regimeId): array
    {
        return DB::table('documents_requis_par_regime')
            ->where('regime_id', $regimeId)
            ->orderBy('ordre')
            ->orderBy('id')
            ->get(['id', 'libelle', 'obligatoire', 'ordre'])
            ->all();
    }

    private function correspondA(array $documents, array $attendus): bool
    {
        if (count($documents) !== count($attendus)) {
            return false;
        }

        foreach ($attendus as $index => $attendu) {
            $document = $documents[$index];
            if (
                $document->libelle !== $attendu['libelle']
                || (bool) $document->obligatoire !== $attendu['obligatoire']
                || (int) $document->ordre !== $index + 1
            ) {
                return false;
            }
        }

        return true;
    }

    private function remplacer(array $documents, array $cibles): void
    {
        foreach ($cibles as $index => $cible) {
            DB::table('documents_requis_par_regime')
                ->where('id', $documents[$index]->id)
                ->update([
                    'libelle' => $cible['libelle'],
                    'obligatoire' => $cible['obligatoire'],
                    'ordre' => $index + 1,
                    'updated_at' => now(),
                ]);
        }
    }
};
