<?php

namespace Tests\Feature;

use App\Enums\RoleUtilisateur;
use App\Enums\StatutActivation;
use App\Models\Agence;
use App\Models\Client;
use App\Models\Conteneur;
use App\Models\Document;
use App\Models\Dossier;
use App\Models\Regime;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Str;
use Tests\TestCase;

class CorrectionsAccesEtCoutsTest extends TestCase
{
    use DatabaseTransactions;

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

        Conteneur::create(['dossier_id' => $dossier->id, 'numero' => 'TSTU1234567', 'type' => '40HC']);
        Conteneur::create(['dossier_id' => $autreDossier->id, 'numero' => 'TSTU1234567', 'type' => '40HC']);

        $this->assertDatabaseCount('conteneurs', 2);
    }

    public function test_un_transitaire_ne_peut_pas_ouvrir_le_conteneur_d_une_autre_agence(): void
    {
        [$transitaire] = $this->preparer();
        [$autreTransitaire, $autreDossier] = $this->preparer();
        $conteneur = Conteneur::create([
            'dossier_id' => $autreDossier->id,
            'numero' => 'TSTU7654321',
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
            'reference' => 'FAC-TEST-'.Str::upper(Str::random(5)),
            'date_facture' => today(),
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
}
