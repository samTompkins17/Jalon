<?php

namespace Tests\Feature;

use App\Enums\RoleUtilisateur;
use App\Enums\StatutActivation;
use App\Models\Agence;
use App\Models\Alerte;
use App\Models\Client;
use App\Models\Conteneur;
use App\Models\Document;
use App\Models\Dossier;
use App\Models\Facture;
use App\Models\JalonConfig;
use App\Models\Regime;
use App\Models\RegimeFranchise;
use App\Models\ParametreAgence;
use App\Models\User;
use App\Services\FactureService;
use App\Services\AlerteService;
use App\Services\FranchiseService;
use App\Support\NumeroConteneur;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Str;
use Tests\TestCase;

class CorrectionsAccesEtCoutsTest extends TestCase
{
    use DatabaseTransactions;

    protected function tearDown(): void
    {
        JalonConfig::oublierCache();
        parent::tearDown();
    }

    public function test_un_jalon_t1_affiche_le_libelle_et_la_condition_de_transit_sans_modifier_les_autres_regimes(): void
    {
        $this->initialiserJalons();
        [, $dossier] = $this->preparer();
        $dossier->regime()->update(['code' => 'T1']);
        $dossier->forceFill(['jalon_actuel' => 6])->save();
        $dossier->refresh();

        $this->assertSame([
            'Dossier créé', 'Documents reçus', 'ECTN / BESC', 'Manifeste déposé',
            'Déclaration soumise', 'Contrôle douanier', 'Droits acquittés',
            'Bon à enlever (BAE)', 'Livré et vide restitué',
        ], array_column(JalonConfig::valeursParDefaut(), 'nom'));
        $this->assertSame('Droits / caution transit', $dossier->jalon_suivant->nom);
        $this->assertStringContainsString('caution de transit constituée', $dossier->jalon_suivant->condition_passage);
        $this->assertSame('Droits acquittés', JalonConfig::valeursParDefaut()[7]['nom']);

        $dossier->regime()->update(['code' => 'C100']);
        $dossier->refresh();

        $this->assertSame('Droits acquittés', $dossier->jalon_suivant->nom);
        $this->assertSame('Droits et taxes liquidés et acquittés à la recette des douanes.', $dossier->jalon_suivant->condition_passage);
    }

    public function test_le_portail_public_affiche_le_jalon_t1_et_sa_condition(): void
    {
        $this->initialiserJalons();
        [$transitaire, $dossier] = $this->preparer();
        $dossier->regime()->update(['code' => 'T1']);
        $dossier->forceFill(['jalon_actuel' => 6])->save();

        $this->get(route('suivi', ['code' => $dossier->code_suivi]))
            ->assertOk()
            ->assertSee('Droits / caution transit')
            ->assertSee('Droits acquittés ou caution de transit constituée et validée pour le régime T1.');

        $this->actingAs($transitaire)
            ->get(route('dossiers.show', $dossier))
            ->assertOk()
            ->assertSee('Droits / caution transit')
            ->assertSee('Droits acquittés ou caution de transit constituée et validée pour le régime T1.');
    }

    public function test_export_dossiers_affiche_le_jalon_suivant_et_sa_condition_t1(): void
    {
        $this->initialiserJalons();
        [, $dossier] = $this->preparer();
        $dossier->regime()->update(['code' => 'T1']);
        $dossier->forceFill(['jalon_actuel' => 6, 'date_ouverture' => today()])->save();
        $comptable = $this->utilisateur($dossier->agence, RoleUtilisateur::Comptable, 'comptable-export-'.Str::random(8));

        $reponse = $this->actingAs($comptable)
            ->get(route('exports.csv', ['type' => 'dossiers', 'periode' => 'tout']))
            ->assertOk();

        $this->assertStringContainsString('Droits / caution transit', $reponse->streamedContent());
        $this->assertStringContainsString('Droits acquittés ou caution de transit constituée et validée pour le régime T1.', $reponse->streamedContent());
    }

    public function test_la_migration_renomme_seulement_les_libelles_par_defaut(): void
    {
        $this->initialiserJalons();
        JalonConfig::updateOrCreate(['ordre' => 2], ['nom' => 'Documents transmis', 'condition_passage' => 'Pièces reçues']);
        JalonConfig::updateOrCreate(['ordre' => 6], ['nom' => 'Contrôle local', 'condition_passage' => 'Condition personnalisée']);
        JalonConfig::tous();

        $migration = require dirname(__DIR__, 2).'/database/migrations/2026_12_26_000005_rename_default_jalon_labels.php';
        $migration->up();

        $this->assertSame('Documents reçus', JalonConfig::where('ordre', 2)->value('nom'));
        $this->assertSame('Contrôle local', JalonConfig::where('ordre', 6)->value('nom'));
        $this->assertSame('Documents reçus', JalonConfig::tous()->firstWhere('ordre', 2)->nom);
    }

    public function test_un_client_ne_peut_pas_ouvrir_l_espace_interne(): void
    {
        [, $dossier, $compteClient] = $this->preparer();

        $document = Document::create([
            'dossier_id' => $dossier->id,
            'type' => 'Note interne',
            'nom_original' => 'note.pdf',
            'chemin' => 'documents/note.pdf',
            'visible_client' => false,
        ]);

        $urls = [
            route('tableau-de-bord'),
            route('dossiers.index'),
            route('dossiers.show', $dossier),
            route('dossiers.documents.telecharger', [$dossier, $document]),
        ];

        foreach ($urls as $url) {
            $this->actingAs($compteClient)->get($url)
                ->assertRedirect(route('portail.tableau-de-bord'));
        }
    }

    public function test_un_client_garde_le_portail_et_le_profil(): void
    {
        [, , $compteClient] = $this->preparer();

        $this->actingAs($compteClient)->get(route('portail.tableau-de-bord'))->assertOk();
        $this->actingAs($compteClient)->get(route('profil.edit'))->assertOk();
    }

    public function test_un_cout_divers_est_enregistre(): void
    {
        [$transitaire, $dossier] = $this->preparer();

        $this->actingAs($transitaire)
            ->post(route('dossiers.couts.store', $dossier), [
                'libelle' => 'Frais divers',
                'categorie' => 'divers',
                'montant' => 5000,
                'date' => today()->toDateString(),
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect();

        $this->assertDatabaseHas('couts', ['dossier_id' => $dossier->id, 'categorie' => 'divers']);
    }

    public function test_un_numero_de_conteneur_peut_etre_reutilise_dans_un_autre_dossier(): void
    {
        [$transitaire, $dossier] = $this->preparer();
        [, $autreDossier] = $this->preparer();

        $numero = $this->numeroConteneur();
        Conteneur::create(['dossier_id' => $dossier->id, 'numero' => $numero, 'type' => '40HC']);
        Conteneur::create(['dossier_id' => $autreDossier->id, 'numero' => $numero, 'type' => '40HC']);

        $this->assertSame(2, Conteneur::whereIn('dossier_id', [$dossier->id, $autreDossier->id])->count());
    }

    public function test_un_transitaire_ne_peut_pas_ouvrir_le_conteneur_d_une_autre_agence(): void
    {
        [$transitaire] = $this->preparer();
        [$autreTransitaire, $autreDossier] = $this->preparer();
        $conteneur = Conteneur::create([
            'dossier_id' => $autreDossier->id,
            'numero' => $this->numeroConteneur(),
            'type' => '40HC',
        ]);

        $this->actingAs($transitaire)
            ->get(route('conteneurs.show', $conteneur->id))
            ->assertNotFound();
    }

    public function test_les_debours_sont_acceptes_et_la_caution_est_exclue_de_la_marge(): void
    {
        [$transitaire, $dossier] = $this->preparer();
        $dossier->factures()->create([
            'agence_id' => $dossier->agence_id,
            'client_id' => $dossier->client_id,
            'numero' => 'FAC-TEST-'.Str::upper(Str::random(5)),
            'date_facture' => today(),
            'date_echeance' => today()->addDays(15),
            'sous_total' => 100000,
            'tva_taux' => 0,
            'tva_montant' => 0,
            'total' => 100000,
        ]);

        foreach ([['debours', 12000], ['caution', 30000]] as [$categorie, $montant]) {
            $this->actingAs($transitaire)->post(route('dossiers.couts.store', $dossier), [
                'libelle' => 'Coût de test',
                'categorie' => $categorie,
                'montant' => $montant,
                'date' => today()->toDateString(),
            ])->assertSessionHasNoErrors();
        }

        $this->assertSame(88000.0, $dossier->fresh()->marge_reelle);
    }

    public function test_une_facture_calcule_la_tva_sur_chaque_ligne_et_garde_le_calcul_historique_uniforme(): void
    {
        [$transitaire, $dossier] = $this->preparer();
        $facture = Facture::create([
            'agence_id' => $dossier->agence_id,
            'client_id' => $dossier->client_id,
            'dossier_id' => $dossier->id,
            'numero' => 'FAC-'.Str::upper(Str::random(8)),
            'date_facture' => today(),
            'date_echeance' => today()->addDays(20),
            'tva_taux' => 18,
            'remise' => 200,
            'total' => 0,
            'sous_total' => 0,
            'tva_montant' => 0,
            'statut' => 'impayee',
            'emise_par' => $transitaire->id,
        ]);
        $facture->lignes()->createMany([
            ['designation' => 'Prestation taxable', 'quantite' => 1, 'prix_unitaire' => 1000, 'montant' => 1000, 'tva_taux' => 18],
            ['designation' => 'Débours exonéré', 'quantite' => 1, 'prix_unitaire' => 1000, 'montant' => 1000, 'tva_taux' => 0],
        ]);

        (new FactureService)->recalculer($facture);

        $this->assertSame(162.0, $facture->fresh()->tva_montant);
        $this->assertSame(1962.0, $facture->fresh()->total);

        $legacy = Facture::create([
            'agence_id' => $dossier->agence_id,
            'client_id' => $dossier->client_id,
            'dossier_id' => $dossier->id,
            'numero' => 'FAC-'.Str::upper(Str::random(8)),
            'date_facture' => today(),
            'date_echeance' => today()->addDays(20),
            'tva_taux' => 18,
            'remise' => 1,
            'total' => 0,
            'sous_total' => 0,
            'tva_montant' => 0,
            'statut' => 'impayee',
            'emise_par' => $transitaire->id,
        ]);
        $legacy->lignes()->createMany(array_fill(0, 3, [
            'designation' => 'Ligne existante', 'quantite' => 1, 'prix_unitaire' => 101, 'montant' => 101, 'tva_taux' => 18,
        ]));
        (new FactureService)->recalculer($legacy);
        $this->assertSame(356.0, $legacy->fresh()->total);
    }

    public function test_la_saisie_groupee_cree_plusieurs_conteneurs_du_meme_type(): void
    {
        [$transitaire, $dossier] = $this->preparer();
        $numeros = [$this->numeroConteneur(1), $this->numeroConteneur(2)];

        $this->actingAs($transitaire)->post(route('dossiers.conteneurs.store', $dossier), [
            'numeros' => implode("\n", $numeros),
            'type' => '40HC',
            'date_arrivee' => today()->toDateString(),
        ])->assertSessionHasNoErrors();

        $this->assertSame(2, Conteneur::where('dossier_id', $dossier->id)->count());
        $this->assertDatabaseHas('conteneurs', ['dossier_id' => $dossier->id, 'numero' => $numeros[0], 'type' => '40HC']);
        $this->assertDatabaseHas('conteneurs', ['dossier_id' => $dossier->id, 'numero' => $numeros[1], 'type' => '40HC']);

        $this->actingAs($transitaire)->post(route('dossiers.conteneurs.store', $dossier), [
            'numeros' => $numeros[0],
            'type' => '40HC',
        ])->assertSessionHasErrors('numeros');
        $this->assertSame(2, Conteneur::where('dossier_id', $dossier->id)->count());
    }

    public function test_la_saisie_groupee_signale_les_doublons_et_formats_invalides_sans_creation_partielle(): void
    {
        [$transitaire, $dossier] = $this->preparer();
        $numero = $this->numeroConteneur(3);

        $this->actingAs($transitaire)->post(route('dossiers.conteneurs.store', $dossier), [
            'numeros' => $numero."\nINVALIDE\n".$numero,
            'type' => '40HC',
        ])->assertSessionHasErrors('numeros');

        $this->assertSame(0, Conteneur::where('dossier_id', $dossier->id)->count());
    }

    public function test_la_surestarie_armateur_part_de_la_date_d_arrivee_et_suit_le_regime_et_la_ligne(): void
    {
        [, $dossier] = $this->preparer();
        $dossier->update(['ligne_maritime' => 'Ligne fictive A']);
        RegimeFranchise::create([
            'regime_id' => $dossier->regime_id,
            'ligne_maritime' => 'Ligne fictive A',
            'jours' => 12,
        ]);

        $fin = (new FranchiseService)->finFranchise($dossier->fresh(), today()->subDays(4), 'Ligne fictive A');

        $this->assertSame(today()->addDays(8)->toDateString(), $fin->toDateString());
    }

    public function test_les_alertes_distinguent_le_compteur_armateur_du_stationnement_terminal(): void
    {
        [, $dossier] = $this->preparer();
        $conteneur = Conteneur::create([
            'dossier_id' => $dossier->id,
            'numero' => $this->numeroConteneur(),
            'type' => '40HC',
            'statut' => 'au_port',
            'fin_franchise' => today()->addDays(2),
            'fin_franchise_terminal' => today()->addDays(2),
            'terminal' => 'Terminal fictif',
        ]);

        (new AlerteService)->generer(false);
        $this->assertSame(2, Alerte::where('conteneur_id', $conteneur->id)->count());
        $this->assertDatabaseHas('alertes', [
            'conteneur_id' => $conteneur->id,
            'compteur' => 'armateur',
            'echeance' => 'J-2',
            'titre' => 'Surestarie armateur à J-2',
        ]);
        $this->assertDatabaseHas('alertes', [
            'conteneur_id' => $conteneur->id,
            'compteur' => 'terminal',
            'echeance' => 'J-2',
            'titre' => 'Stationnement terminal à J-2',
        ]);
    }

    public function test_le_stationnement_terminal_est_calcule_seulement_avec_un_nombre_de_jours_configure(): void
    {
        [$transitaire, $dossier] = $this->preparer();
        $this->assertSame(['PIA import' => 25], ParametreAgence::valeur($dossier->agence_id, 'franchise_terminaux'));
        ParametreAgence::create([
            'agence_id' => $dossier->agence_id,
            'cle' => 'franchise_terminaux',
            'valeur' => ['Terminal fictif' => 25, 'Terminal sans délai' => null],
            'groupe' => 'transit',
        ]);

        foreach ([[$this->numeroConteneur(5), 'Terminal fictif'], [$this->numeroConteneur(6), 'Terminal sans délai']] as [$numero, $terminal]) {
            $this->actingAs($transitaire)->post(route('dossiers.conteneurs.store', $dossier), [
                'numeros' => $numero,
                'type' => '40HC',
                'terminal' => $terminal,
                'date_debut_stationnement' => today()->toDateString(),
            ])->assertSessionHasNoErrors();
        }

        $avecFranchise = Conteneur::where('dossier_id', $dossier->id)->where('terminal', 'Terminal fictif')->firstOrFail();
        $this->assertSame(25, $avecFranchise->jours_gratuits_terminal);
        $this->assertSame(today()->addDays(25)->toDateString(), $avecFranchise->fin_franchise_terminal->toDateString());
        $this->assertDatabaseHas('conteneurs', [
            'dossier_id' => $dossier->id,
            'terminal' => 'Terminal sans délai',
            'jours_gratuits_terminal' => null,
            'fin_franchise_terminal' => null,
        ]);
    }

    /** @return array{0: User, 1: Dossier, 2: User} */
    private function preparer(): array
    {
        $suffixe = Str::lower(Str::random(8));

        $agence = Agence::create(['nom' => 'Agence test', 'slug' => 'agence-'.$suffixe, 'type' => 'agence']);
        $transitaire = $this->utilisateur($agence, RoleUtilisateur::Transitaire, 't-'.$suffixe);

        $client = Client::create([
            'agence_id' => $agence->id,
            'transitaire_id' => $transitaire->id,
            'code' => 'CLI-'.$suffixe,
            'nom' => 'Client test',
        ]);

        $regime = Regime::create(['code' => Str::upper(Str::random(6)), 'nom' => 'Régime test']);

        $dossier = Dossier::create([
            'agence_id' => $agence->id,
            'client_id' => $client->id,
            'transitaire_id' => $transitaire->id,
            'regime_id' => $regime->id,
            'reference' => 'JL-'.$suffixe,
            'code_suivi' => Str::upper(Str::random(9)),
            'brouillon' => false,
        ]);

        $compteClient = $this->utilisateur($agence, RoleUtilisateur::Client, 'c-'.$suffixe, $client->id);

        return [$transitaire, $dossier, $compteClient];
    }

    private function initialiserJalons(): void
    {
        foreach (JalonConfig::valeursParDefaut() as $ordre => $jalon) {
            JalonConfig::firstOrCreate(['ordre' => $ordre], [
                'nom' => $jalon['nom'],
                'condition_passage' => $jalon['condition'],
                'visible_client' => true,
            ]);
        }

        JalonConfig::oublierCache();
    }

    private function utilisateur(Agence $agence, RoleUtilisateur $role, string $identifiant, ?int $clientId = null): User
    {
        return User::create([
            'agence_id' => $agence->id,
            'client_id' => $clientId,
            'nom' => 'Utilisateur test',
            'email' => $identifiant.'@example.test',
            'password' => 'motdepasse-test',
            'role' => $role,
            'statut_activation' => StatutActivation::Actif,
        ]);
    }

    private function numeroConteneur(?int $sequence = null): string
    {
        $sequence ??= random_int(1, 999999);
        $numero = 'ABCU'.str_pad((string) $sequence, 6, '0', STR_PAD_LEFT);
        $somme = 0;
        for ($i = 0; $i < 10; $i++) {
            $c = $numero[$i];
            $ordinal = ord($c) - ord('A') + 10;
            $valeur = ctype_digit($c) ? (int) $c : $ordinal + intdiv($ordinal - 1, 10);
            $somme += $valeur * (2 ** $i);
        }

        return $numero.(string) (($somme % 11) % 10);
    }
}
