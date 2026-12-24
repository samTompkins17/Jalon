<?php

namespace Tests\Feature;

use App\Console\Commands\SauvegarderDonnees;
use App\Enums\RoleUtilisateur;
use App\Enums\StatutActivation;
use App\Enums\StatutConteneur;
use App\Models\Agence;
use App\Models\Client;
use App\Models\Conteneur;
use App\Models\Dossier;
use App\Models\Facture;
use App\Models\FactureLigne;
use App\Models\Invitation;
use App\Models\Regime;
use App\Models\RegimeFranchise;
use App\Models\User;
use App\Services\AlerteService;
use App\Services\FactureService;
use App\Services\FranchiseService;
use App\Services\ReferenceService;
use Illuminate\Console\OutputStyle;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Symfony\Component\Console\Input\ArrayInput;
use Symfony\Component\Console\Output\NullOutput;
use Tests\TestCase;

class CorrectionsRapportTest extends TestCase
{
    use DatabaseTransactions;

    public function test_un_compte_desactive_est_deconnecte(): void
    {
        [$agence, $admin] = $this->preparer();
        $admin->forceFill(['statut_activation' => StatutActivation::Expire])->save();

        $this->actingAs($admin)
            ->get(route('tableau-de-bord'))
            ->assertRedirect(route('connexion'))
            ->assertSessionHas('erreur');

        $this->assertGuest();
    }

    public function test_inviter_un_client_avec_email_deja_pris_ne_plante_pas(): void
    {
        [, $admin, $client] = $this->preparer();

        // Le même e-mail est déjà rattaché à un autre compte utilisateur.
        User::create([
            'agence_id' => $client->agence_id,
            'nom' => 'Autre compte',
            'email' => 'pris-'.Str::lower(Str::random(6)).'@example.test',
            'password' => 'motdepasse',
            'role' => RoleUtilisateur::Transitaire,
            'statut_activation' => StatutActivation::Actif,
        ]);

        $client->forceFill(['email' => User::latest('id')->value('email')])->save();

        $this->actingAs($admin)
            ->post(route('clients.invitation', $client))
            ->assertRedirect()
            ->assertSessionHas('erreur');
    }

    public function test_un_numero_de_conteneur_en_minuscules_ou_avec_espaces_est_rejete(): void
    {
        [, , , $dossier, $transitaire] = $this->preparer();

        Conteneur::create([
            'dossier_id' => $dossier->id,
            'numero' => 'MSCU1234567',
            'type' => '40HC',
            'statut' => StatutConteneur::AuPort,
        ]);

        $this->actingAs($transitaire)
            ->post(route('dossiers.conteneurs.store', $dossier), [
                'numero' => 'mscu 1234567',
                'type' => '40HC',
            ])
            ->assertSessionHasErrors('numero');
    }

    public function test_archiver_un_client_desactive_son_portail(): void
    {
        [, $admin, $client] = $this->preparer();

        $portail = User::create([
            'agence_id' => $client->agence_id,
            'client_id' => $client->id,
            'nom' => 'Portail client',
            'email' => 'portail-'.Str::lower(Str::random(6)).'@example.test',
            'password' => 'motdepasse',
            'role' => RoleUtilisateur::Client,
            'statut_activation' => StatutActivation::Actif,
        ]);

        $invitation = Invitation::create([
            'agence_id' => $client->agence_id,
            'user_id' => $portail->id,
            'client_id' => $client->id,
            'email' => $portail->email,
            'nom' => $client->nom,
            'role' => RoleUtilisateur::Client,
            'token' => Invitation::genererToken(),
            'expires_at' => now()->addDays(7),
            'invited_by' => $admin->id,
        ]);

        $this->actingAs($admin)
            ->delete(route('clients.archiver', $client))
            ->assertRedirect(route('clients.index'));

        $this->assertSoftDeleted('clients', ['id' => $client->id]);
        $this->assertSame(StatutActivation::Expire, $portail->fresh()->statut_activation);
        $this->assertTrue($invitation->fresh()->expires_at->isPast());

        // Le portail ne plante plus : le compte désactivé est déconnecté.
        $this->actingAs($portail->fresh())
            ->get(route('portail.tableau-de-bord'))
            ->assertRedirect(route('connexion'));
    }

    public function test_un_dossier_brouillon_ne_peut_pas_avancer_de_jalon(): void
    {
        [, , , $dossier, $transitaire] = $this->preparer(brouillon: true);

        $this->actingAs($transitaire)
            ->post(route('dossiers.jalon', $dossier), [
                'date_passage' => today()->toDateString(),
            ])
            ->assertStatus(422);

        $this->assertSame(1, $dossier->fresh()->jalon_actuel);
    }

    public function test_un_conteneur_deja_en_retard_cree_une_alerte_j0(): void
    {
        [, , , $dossier, $transitaire] = $this->preparer();

        RegimeFranchise::create([
            'regime_id' => $dossier->regime_id,
            'ligne_maritime' => 'Ligne A',
            'jours' => 2,
        ]);

        $dossier->forceFill(['ligne_maritime' => 'Ligne A'])->save();

        // Franchise de 2 jours, arrivée il y a 5 jours : déjà dépassée.
        $this->actingAs($transitaire)
            ->post(route('dossiers.conteneurs.store', $dossier), [
                'numero' => 'TCLU7654321',
                'type' => '40HC',
                'date_arrivee' => today()->subDays(5)->toDateString(),
            ])
            ->assertRedirect();

        $conteneur = Conteneur::where('numero', 'TCLU7654321')->firstOrFail();

        $this->assertNotNull($conteneur->fin_franchise);
        $this->assertTrue($conteneur->fin_franchise->isPast());
        $this->assertDatabaseHas('alertes', [
            'conteneur_id' => $conteneur->id,
            'echeance' => 'J0',
            'gravite' => 'critique',
        ]);
    }

    public function test_le_planificateur_rattrape_une_franchise_deja_depassee(): void
    {
        [, , , $dossier] = $this->preparer();

        $conteneur = Conteneur::create([
            'dossier_id' => $dossier->id,
            'numero' => 'HLXU1111111',
            'type' => '20DV',
            'statut' => StatutConteneur::AuPort,
            'date_arrivee' => today()->subDays(10),
            'fin_franchise' => today()->subDay(),
        ]);

        app(AlerteService::class)->generer();

        $this->assertDatabaseHas('alertes', [
            'conteneur_id' => $conteneur->id,
            'echeance' => 'J0',
        ]);
    }

    public function test_les_references_utilisent_l_annee_courante_et_remettent_le_compteur_a_zero(): void
    {
        $agence = Agence::create([
            'nom' => 'Agence refs',
            'slug' => 'agence-refs-'.Str::lower(Str::random(6)),
            'type' => 'agence',
            'dossier_annee' => 2020,
            'dossier_increment' => 41,
        ]);

        $references = new ReferenceService;

        $this->assertSame('JL-'.now()->year.'-0001', $references->dossier($agence));
        $this->assertSame('JL-'.now()->year.'-0002', $references->dossier($agence));

        $agence->refresh();
        $this->assertSame((int) now()->year, $agence->dossier_annee);
        $this->assertSame(3, $agence->dossier_increment);
    }

    public function test_modifier_la_ligne_maritime_recalcule_la_franchise(): void
    {
        [, , $client, $dossier, $transitaire] = $this->preparer();

        RegimeFranchise::create(['regime_id' => $dossier->regime_id, 'ligne_maritime' => 'Ligne A', 'jours' => 2]);
        RegimeFranchise::create(['regime_id' => $dossier->regime_id, 'ligne_maritime' => 'Ligne B', 'jours' => 10]);

        $dossier->forceFill(['ligne_maritime' => 'Ligne A'])->save();

        $conteneur = Conteneur::create([
            'dossier_id' => $dossier->id,
            'numero' => 'MSKU2222222',
            'type' => '40HC',
            'statut' => StatutConteneur::AuPort,
            'date_arrivee' => today(),
            'ligne_maritime' => 'Ligne A',
        ]);

        app(FranchiseService::class)->appliquer($conteneur->fresh(), 'Ligne A');
        $this->assertSame(today()->addDays(2)->toDateString(), $conteneur->fresh()->fin_franchise->toDateString());

        $this->actingAs($transitaire)
            ->put(route('dossiers.update', $dossier), [
                'client_id' => $client->id,
                'regime_id' => $dossier->regime_id,
                'ligne_maritime' => 'Ligne B',
                'nature_marchandise' => 'Café vert',
                'brouillon' => 0,
            ])
            ->assertRedirect();

        $conteneur->refresh();
        $this->assertSame('Ligne B', $conteneur->ligne_maritime);
        $this->assertSame(today()->addDays(10)->toDateString(), $conteneur->fin_franchise->toDateString());
    }

    public function test_un_paiement_superieur_au_solde_est_refuse(): void
    {
        [, $admin, $client, $dossier] = $this->preparer();

        $facture = $this->facture($dossier->agence, $client, $dossier, 10000);

        $this->actingAs($admin)
            ->post(route('facturation.paiement', $facture), [
                'montant' => 15000,
                'mode' => 'virement',
                'date_paiement' => today()->toDateString(),
            ])
            ->assertSessionHasErrors('montant');

        $this->assertDatabaseMissing('paiements', ['facture_id' => $facture->id]);

        $this->actingAs($admin)
            ->post(route('facturation.paiement', $facture), [
                'montant' => 4000,
                'mode' => 'virement',
                'date_paiement' => today()->toDateString(),
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('paiements', ['facture_id' => $facture->id, 'montant' => 4000]);
        $this->assertSame('partielle', $facture->fresh()->statut->value);
    }

    public function test_les_exports_csv_neutralisent_les_formules(): void
    {
        [, $admin, $client] = $this->preparer();
        $client->forceFill(['nom' => '=1+1'])->save();

        $reponse = $this->actingAs($admin)->get(route('exports.csv', 'clients'));

        $reponse->assertOk();
        $this->assertStringContainsString("'=1+1", $reponse->streamedContent());
    }

    public function test_la_purge_des_sauvegardes_inclut_les_tar_gz(): void
    {
        $dossier = storage_path('app/backups-test-'.Str::lower(Str::random(6)));
        File::ensureDirectoryExists($dossier);

        $ancien = $dossier.'/prive-2020-01-01_000000.tar.gz';
        $recent = $dossier.'/prive-'.now()->format('Y-m-d_His').'.tar.gz';
        File::put($ancien, 'ancien');
        File::put($recent, 'recent');
        touch($ancien, now()->subDays(30)->getTimestamp());

        $commande = new SauvegarderDonnees;
        $commande->setOutput(new OutputStyle(
            new ArrayInput([]),
            new NullOutput,
        ));
        $methode = new \ReflectionMethod($commande, 'purger');
        $methode->setAccessible(true);
        $methode->invoke($commande, $dossier, 7);

        $this->assertFileDoesNotExist($ancien);
        $this->assertFileExists($recent);

        File::deleteDirectory($dossier);
    }

    public function test_le_modele_env_production_utilise_le_bon_scheme_mail(): void
    {
        $contenu = file_get_contents(base_path('.env.production.example'));

        $this->assertStringContainsString('MAIL_SCHEME=smtp', $contenu);
        $this->assertStringNotContainsString('MAIL_SCHEME=tls', $contenu);
    }

    public function test_la_page_animations_reste_disponible_hors_production(): void
    {
        $this->get('/animations')->assertOk();
    }

    // ------------------------------------------------------------------ Aides

    /** @return array{0: Agence, 1: User, 2: Client, 3: Dossier, 4: User} */
    private function preparer(bool $brouillon = false): array
    {
        $suffixe = Str::lower(Str::random(8));

        $agence = Agence::create([
            'nom' => 'Agence test',
            'slug' => 'agence-'.$suffixe,
            'type' => 'agence',
            'active' => true,
        ]);

        $admin = $this->utilisateur($agence, RoleUtilisateur::Administrateur, 'a-'.$suffixe);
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
            'brouillon' => $brouillon,
        ]);

        return [$agence, $admin, $client, $dossier, $transitaire];
    }

    private function utilisateur(Agence $agence, RoleUtilisateur $role, string $identifiant): User
    {
        return User::create([
            'agence_id' => $agence->id,
            'nom' => 'Utilisateur test',
            'email' => $identifiant.'@example.test',
            'password' => 'motdepasse-test',
            'role' => $role,
            'statut_activation' => StatutActivation::Actif,
        ]);
    }

    private function facture(Agence $agence, Client $client, Dossier $dossier, float $total): Facture
    {
        $facture = Facture::create([
            'agence_id' => $agence->id,
            'client_id' => $client->id,
            'dossier_id' => $dossier->id,
            'numero' => 'FA-TEST-'.Str::upper(Str::random(6)),
            'date_facture' => today(),
            'date_echeance' => today()->addDays(30),
            'tva_taux' => 0,
            'statut' => 'impayee',
        ]);

        FactureLigne::create([
            'facture_id' => $facture->id,
            'designation' => 'Prestation test',
            'quantite' => 1,
            'prix_unitaire' => $total,
            'montant' => $total,
            'ordre' => 0,
        ]);

        app(FactureService::class)->recalculer($facture->fresh('lignes'));

        return $facture->fresh();
    }
}
