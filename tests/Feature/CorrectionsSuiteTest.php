<?php

namespace Tests\Feature;

use App\Models\Alerte;
use App\Models\Client;
use App\Models\Conteneur;
use App\Models\Dossier;
use App\Models\Facture;
use App\Models\Paiement;
use App\Models\ParametreAgence;
use App\Models\Regime;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class CorrectionsSuiteTest extends TestCase
{
    use DatabaseTransactions;

    private Regime $regime;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
        $this->regime = Regime::create(['code' => 'TST1', 'nom' => 'Régime test']);
    }

    public function test_deux_agences_aux_memes_references_ouvrent_chacune_les_leurs(): void
    {
        [$a, , $dossierA] = $this->agence('aaa');
        [$b, $clientB, $dossierB, $factureB] = $this->agence('bbb');

        $this->assertSame($dossierA->reference, $dossierB->reference);

        $this->actingAs($b);
        $this->get(route('dossiers.show', $dossierB))->assertOk();
        $this->get(route('clients.show', $clientB))->assertOk();
        $this->get(route('facturation.show', $factureB))->assertOk();

        $this->actingAs($a)->get(route('dossiers.show', $dossierA))
            ->assertOk()->assertSee('Client aaa')->assertDontSee('Client bbb');
    }

    public function test_le_client_d_un_dossier_facture_ne_change_pas(): void
    {
        [$a, $client, $dossier] = $this->agence('aaa');
        $autre = $this->client($a, 'autre');

        $this->actingAs($a)->put(route('dossiers.update', $dossier), [
            'client_id' => $autre->id,
            'regime_id' => $this->regime->id,
            'ligne_maritime' => 'MSC',
            'nature_marchandise' => 'Divers',
        ])->assertSessionHasErrors('client_id');

        $this->assertSame($client->id, $dossier->fresh()->client_id);
    }

    public function test_paiement_futur_et_remise_excessive_sont_refuses(): void
    {
        [$a, $client, $dossier, $facture] = $this->agence('aaa');
        $this->actingAs($a);

        $this->post(route('facturation.paiement', $facture), [
            'montant' => 100,
            'mode' => \App\Enums\ModePaiement::cases()[0]->value,
            'date_paiement' => today()->addDay()->toDateString(),
        ])->assertSessionHasErrors('date_paiement');
        $this->assertSame(0, Paiement::where('facture_id', $facture->id)->count());

        $this->post(route('facturation.store'), $this->donneesFacture($client, $dossier) + ['remise' => 5000])
            ->assertSessionHasErrors('remise');
        $this->assertSame(1, Facture::where('agence_id', $a->agence_id)->count());
    }

    public function test_un_seuil_d_alerte_desactive_est_respecte(): void
    {
        [$a, , $dossier] = $this->agence('aaa');
        ParametreAgence::create(['agence_id' => $a->agence_id, 'cle' => 'alertes_seuil_j0', 'valeur' => false, 'groupe' => 'alertes']);

        $this->actingAs($a)->post(route('dossiers.conteneurs.store', $dossier), [
            'numero' => 'TSTU0000001',
            'type' => '40HC',
            'date_arrivee' => today()->subDays(20)->toDateString(),
        ]);

        $this->assertSame(1, Conteneur::where('dossier_id', $dossier->id)->count());
        $this->assertSame(0, Alerte::where('dossier_id', $dossier->id)->count());
    }

    public function test_la_longueur_de_mot_de_passe_de_l_agence_est_appliquee(): void
    {
        [$a] = $this->agence('aaa');
        ParametreAgence::updateOrCreate(
            ['agence_id' => $a->agence_id, 'cle' => 'securite_longueur_mot_de_passe'],
            ['valeur' => 12, 'groupe' => 'securite'],
        );

        $this->actingAs($a)->put(route('profil.mot-de-passe'), [
            'current_password' => 'abcdef12',
            'mot_de_passe_actuel' => 'abcdef12',
            'password' => 'abcdef123',
            'password_confirmation' => 'abcdef123',
        ])->assertSessionHasErrors('password');
    }

    public function test_une_session_inactive_est_fermee(): void
    {
        [$a] = $this->agence('aaa');

        $this->actingAs($a)
            ->withSession(['derniere_activite' => now()->subMinutes(121)->timestamp])
            ->get(route('dossiers.index'))
            ->assertRedirect(route('connexion'));
    }

    public function test_un_lien_de_reinitialisation_de_plus_d_une_heure_est_refuse(): void
    {
        [$a] = $this->agence('aaa');
        Auth::logout();
        DB::table('password_reset_tokens')->insert([
            'email' => $a->email, 'token' => Hash::make('jeton'), 'created_at' => now()->subMinutes(61),
        ]);

        $this->post(route('mot-de-passe.reinitialiser'), [
            'token' => 'jeton', 'email' => $a->email,
            'password' => 'nouveau123', 'password_confirmation' => 'nouveau123',
        ])->assertSessionHasErrors('email');
    }

    public function test_un_membre_en_attente_ne_devient_pas_actif_par_le_bouton_statut(): void
    {
        [$a] = $this->agence('aaa');
        $a->forceFill(['role' => 'administrateur', 'est_transitaire_solo' => false])->save();
        $this->actingAs($a->fresh())->post(route('equipe.invitation.store'), [
            'nom' => 'M', 'email' => 'm@example.test', 'role' => 'transitaire',
        ]);
        $membre = User::where('email', 'm@example.test')->firstOrFail();

        $this->post(route('equipe.membre.statut', $membre))->assertSessionHas('erreur');
        $this->assertSame('en_attente', $membre->fresh()->statut_activation->value);

        $this->travel(30)->days();
        $this->withSession(['derniere_activite' => now()->timestamp])->get(route('equipe.index'))->assertSee('m@example.test');
    }

    /** @return array{0: User, 1: Client, 2: Dossier, 3: Facture} */
    private function agence(string $nom): array
    {
        Auth::logout();
        $this->post(route('inscription.store'), [
            'nom' => $nom, 'email' => "$nom@example.test", 'telephone' => '90', 'password' => 'abcdef12',
        ]);
        $utilisateur = User::where('email', "$nom@example.test")->firstOrFail();
        $client = $this->client($utilisateur, $nom);

        $this->post(route('dossiers.store'), [
            'client_id' => $client->id, 'regime_id' => $this->regime->id,
            'ligne_maritime' => 'MSC', 'nature_marchandise' => 'Divers',
        ]);
        $dossier = Dossier::where('agence_id', $utilisateur->agence_id)->firstOrFail();

        $this->post(route('facturation.store'), $this->donneesFacture($client, $dossier));

        return [$utilisateur, $client, $dossier, Facture::where('agence_id', $utilisateur->agence_id)->firstOrFail()];
    }

    private function client(User $utilisateur, string $nom): Client
    {
        $this->actingAs($utilisateur)->post(route('clients.store'), [
            'type' => 'entreprise', 'nom' => "Client $nom", 'contact_nom' => 'X',
            'telephone' => '90', 'email' => "client-$nom-{$utilisateur->id}@example.test",
        ]);

        return Client::where('agence_id', $utilisateur->agence_id)->where('nom', "Client $nom")->firstOrFail();
    }

    private function donneesFacture(Client $client, Dossier $dossier): array
    {
        return [
            'client_id' => $client->id, 'dossier_id' => $dossier->id,
            'date_facture' => today()->toDateString(), 'date_echeance' => today()->toDateString(),
            'tva_taux' => 18,
            'lignes' => [['designation' => 'Honoraires', 'quantite' => 1, 'prix_unitaire' => 1000]],
        ];
    }
}
