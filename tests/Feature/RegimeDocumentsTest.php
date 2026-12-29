<?php

namespace Tests\Feature;

use App\Enums\RoleUtilisateur;
use App\Enums\StatutActivation;
use App\Models\Agence;
use App\Models\DocumentRequisRegime;
use App\Models\Regime;
use App\Models\User;
use Database\Seeders\RegimeSeeder;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class RegimeDocumentsTest extends TestCase
{

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'database.default' => 'sqlite',
            'database.connections.sqlite.database' => ':memory:',
        ]);
        DB::purge();
        DB::setDefaultConnection('sqlite');
        Artisan::call('migrate:fresh', ['--force' => true]);
    }

    private const ANCIEN_DEFAUT = [
        'Facture commerciale',
        'Certificat d\'origine',
        'Liste de colisage',
        'Connaissement (B/L)',
        'Déclaration d\'importation',
        'Attestation ECTN / BESC',
    ];

    public function test_le_seeder_preserve_une_liste_de_documents_personnalisee(): void
    {
        $regime = Regime::create(['code' => 'C100', 'nom' => 'Consommation directe']);
        $personnalise = DocumentRequisRegime::create([
            'regime_id' => $regime->id,
            'libelle' => 'Autorisation spéciale de test',
            'obligatoire' => false,
            'ordre' => 3,
        ]);

        (new RegimeSeeder)->run();
        (new RegimeSeeder)->run();

        $this->assertSame(1, $regime->documentsRequis()->count());
        $this->assertSame(
            $personnalise->only(['libelle', 'obligatoire', 'ordre']),
            $regime->documentsRequis()->first()->only(['libelle', 'obligatoire', 'ordre'])
        );
    }

    public function test_le_seeder_cree_les_pieces_facultatives_sur_une_base_vierge(): void
    {
        (new RegimeSeeder)->run();

        $regime = Regime::where('code', 'C100')->firstOrFail();
        $documents = $regime->documentsRequis()->get()->keyBy('libelle');

        $this->assertFalse($documents['Certificat d\'origine']->obligatoire);
        $this->assertFalse($documents['Déclaration d\'importation']->obligatoire);
        $this->assertTrue($documents['Facture commerciale']->obligatoire);
    }

    public function test_la_migration_convertit_uniquement_les_listes_egales_a_l_ancien_defaut(): void
    {
        $regimes = collect(['C100', 'T1', 'RX', 'EN'])->mapWithKeys(function (string $code) {
            $regime = Regime::create(['code' => $code, 'nom' => 'Régime '.$code]);
            $this->ajouterDocuments($regime, self::ANCIEN_DEFAUT);

            return [$code => $regime];
        });
        $regimePersonnalise = Regime::create(['code' => 'ZZ', 'nom' => 'Régime personnalisé']);
        $this->ajouterDocuments($regimePersonnalise, self::ANCIEN_DEFAUT);
        $regimePersonnalise->documentsRequis()
            ->where('libelle', 'Certificat d\'origine')
            ->update(['obligatoire' => false]);

        $migration = require database_path('migrations/2026_12_29_000000_normalize_default_regime_documents.php');
        $migration->up();

        $consommation = $regimes['C100']->documentsRequis()->get()->keyBy('libelle');
        $this->assertFalse($consommation['Certificat d\'origine']->obligatoire);
        $this->assertFalse($consommation['Déclaration d\'importation']->obligatoire);

        $transit = $regimes['T1']->documentsRequis()->pluck('libelle')->all();
        $this->assertContains('Déclaration de transit', $transit);
        $this->assertNotContains('Déclaration d\'importation', $transit);

        $reexport = $regimes['RX']->documentsRequis()->get()->keyBy('libelle');
        $this->assertTrue($reexport->has('Déclaration de réexportation'));
        $this->assertFalse($reexport['Attestation ECTN / BESC']->obligatoire);

        $entrepot = $regimes['EN']->documentsRequis()->pluck('libelle')->all();
        $this->assertContains('Déclaration de mise en entrepôt', $entrepot);

        $personnalise = $regimePersonnalise->documentsRequis()->get()->keyBy('libelle');
        $this->assertFalse($personnalise['Certificat d\'origine']->obligatoire);
        $this->assertTrue($personnalise->has('Déclaration d\'importation'));
        $this->assertFalse($personnalise->has('Déclaration de transit'));
    }

    public function test_sans_regime_actif_le_formulaire_affiche_un_message_et_desactive_la_creation(): void
    {
        $utilisateur = $this->creerTransitaire();

        $this->actingAs($utilisateur)
            ->get(route('dossiers.creation'))
            ->assertOk()
            ->assertSee('Aucun régime douanier actif')
            ->assertSee('Activez un régime dans les paramètres avant de créer un dossier.')
            ->assertSee('disabled', false)
            ->assertSee('Les pièces facultatives peuvent être ajoutées depuis la fiche du dossier.');

        $this->actingAs($utilisateur)
            ->post(route('dossiers.store'), [])
            ->assertSessionHasErrors('regime_id');
    }

    private function ajouterDocuments(Regime $regime, array $libelles): void
    {
        foreach ($libelles as $index => $libelle) {
            DocumentRequisRegime::create([
                'regime_id' => $regime->id,
                'libelle' => $libelle,
                'obligatoire' => true,
                'ordre' => $index + 1,
            ]);
        }
    }

    private function creerTransitaire(): User
    {
        $suffixe = Str::lower(Str::random(8));
        $agence = Agence::create([
            'nom' => 'Agence test',
            'slug' => 'agence-'.$suffixe,
            'type' => 'agence',
        ]);

        return User::create([
            'agence_id' => $agence->id,
            'nom' => 'Transitaire test',
            'email' => 'transitaire-'.$suffixe.'@example.test',
            'password' => 'motdepasse-test',
            'role' => RoleUtilisateur::Transitaire,
            'statut_activation' => StatutActivation::Actif,
        ]);
    }
}
