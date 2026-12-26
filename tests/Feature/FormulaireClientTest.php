<?php

namespace Tests\Feature;

use App\Enums\RoleUtilisateur;
use App\Enums\StatutActivation;
use App\Models\Agence;
use App\Models\Client;
use App\Models\Facture;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Str;
use Tests\TestCase;

class FormulaireClientTest extends TestCase
{
    use DatabaseTransactions;

    public function test_le_formulaire_change_sans_rechargement_selon_le_type_et_marque_les_champs_requis(): void
    {
        [$admin] = $this->preparer();

        $this->actingAs($admin)
            ->get(route('clients.creation'))
            ->assertOk()
            ->assertSee('Raison sociale')
            ->assertSee('Nom et prénom')
            ->assertSee('Contact principal')
            ->assertSee('Coordonnées')
            ->assertSee('NIF')
            ->assertSee('data-label-particulier="Nom et prénom"', false)
            ->assertSee('Passer en particulier effacera le contact principal', false)
            ->assertSee('WhatsApp identique au téléphone');
    }

    public function test_une_fiche_particulier_ignore_et_efface_les_champs_reserves_aux_entreprises(): void
    {
        [$admin] = $this->preparer();

        $this->actingAs($admin)
            ->post(route('clients.store'), [
                'type' => 'particulier',
                'nom' => 'Personne Exemple',
                'telephone' => '+228 90000000',
                'whatsapp_identique' => '1',
                'whatsapp' => '+228 91111111',
                'contact_nom' => ['valeur invalide ignorée'],
                'fonction' => ['valeur invalide ignorée'],
                'nif' => ['valeur invalide ignorée'],
            ])
            ->assertSessionHasNoErrors();

        $client = Client::where('nom', 'Personne Exemple')->firstOrFail();

        $this->assertSame('particulier', $client->type);
        $this->assertNull($client->contact_nom);
        $this->assertNull($client->fonction);
        $this->assertNull($client->nif);
        $this->assertSame('+228 90000000', $client->whatsapp);
    }

    public function test_une_entreprise_peut_enregistrer_son_nif_avec_un_email_seul(): void
    {
        [$admin] = $this->preparer();

        $this->actingAs($admin)
            ->post(route('clients.store'), [
                'type' => 'entreprise',
                'nom' => 'Entreprise Exemple',
                'contact_nom' => 'Contact Exemple',
                'fonction' => 'Gestion',
                'nif' => 'NIF-TEST-001',
                'email' => 'entreprise@example.test',
            ])
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('clients', [
            'nom' => 'Entreprise Exemple',
            'type' => 'entreprise',
            'contact_nom' => 'Contact Exemple',
            'fonction' => 'Gestion',
            'nif' => 'NIF-TEST-001',
        ]);
    }

    public function test_un_telephone_ou_un_email_est_requis_et_les_valeurs_sont_conservees_apres_erreur(): void
    {
        [$admin] = $this->preparer();

        $this->actingAs($admin)
            ->from(route('clients.creation'))
            ->post(route('clients.store'), [
                'type' => 'particulier',
                'nom' => 'Personne Exemple',
                'contact_nom' => 'Contact conservé après erreur',
                'fonction' => 'Fonction conservée après erreur',
                'nif' => 'NIF conservé après erreur',
            ])
            ->assertSessionHasErrors(['telephone', 'email'])
            ->assertSessionHasInput('type', 'particulier')
            ->assertSessionHasInput('nom', 'Personne Exemple')
            ->assertSessionHasInput('contact_nom', 'Contact conservé après erreur')
            ->assertSessionHasInput('fonction', 'Fonction conservée après erreur')
            ->assertSessionHasInput('nif', 'NIF conservé après erreur')
            ->assertRedirect(route('clients.creation'));

        $this->get(route('clients.creation'))
            ->assertOk()
            ->assertSee('value="particulier" selected', false)
            ->assertSee('value="Personne Exemple"', false)
            ->assertSee('value="Contact conservé après erreur"', false);
    }

    public function test_passer_une_entreprise_en_particulier_efface_contact_fonction_et_nif(): void
    {
        [$admin, $client] = $this->preparer();
        $compteClient = User::create([
            'agence_id' => $admin->agence_id,
            'client_id' => $client->id,
            'nom' => 'Contact Exemple',
            'email' => 'portail@example.test',
            'password' => 'motdepasse-test',
            'role' => RoleUtilisateur::Client,
            'statut_activation' => StatutActivation::Actif,
        ]);

        $this->actingAs($admin)
            ->put(route('clients.update', $client), [
                'type' => 'particulier',
                'nom' => 'Afi Exemple',
                'telephone' => '+228 90000000',
                'contact_nom' => 'Donnée à effacer',
                'fonction' => 'Donnée à effacer',
                'nif' => 'NIF-À-EFFACER',
            ])
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('clients', [
            'id' => $client->id,
            'type' => 'particulier',
            'nom' => 'Afi Exemple',
            'contact_nom' => null,
            'fonction' => null,
            'nif' => null,
        ]);

        $this->actingAs($compteClient)
            ->get(route('portail.tableau-de-bord'))
            ->assertOk()
            ->assertSee('Bonjour, Afi');

        $facture = Facture::create([
            'agence_id' => $admin->agence_id,
            'client_id' => $client->id,
            'numero' => 'FA-TEST-'.Str::upper(Str::random(8)),
            'date_facture' => today(),
            'date_echeance' => today()->addDays(30),
        ]);

        $this->actingAs($admin)
            ->get(route('facturation.imprimable', $facture))
            ->assertOk()
            ->assertDontSee('NIF :')
            ->assertDontSee('Contact Exemple');
    }

    public function test_le_nif_entreprise_apparait_sur_la_facture_imprimable(): void
    {
        [$admin, $client] = $this->preparer();
        $client->update(['nif' => 'NIF-TEST-002']);
        $facture = Facture::create([
            'agence_id' => $admin->agence_id,
            'client_id' => $client->id,
            'numero' => 'FA-TEST-'.Str::upper(Str::random(8)),
            'date_facture' => today(),
            'date_echeance' => today()->addDays(30),
        ]);

        $this->actingAs($admin)
            ->get(route('facturation.imprimable', $facture))
            ->assertOk()
            ->assertSee('NIF : NIF-TEST-002');
    }

    /** @return array{0: User, 1: Client} */
    private function preparer(): array
    {
        $suffixe = Str::lower(Str::random(9));
        $agence = Agence::create([
            'nom' => 'Agence test '.$suffixe,
            'slug' => 'agence-test-'.$suffixe,
            'type' => 'agence',
        ]);
        $admin = User::create([
            'agence_id' => $agence->id,
            'nom' => 'Administrateur test',
            'email' => 'admin-'.$suffixe.'@example.test',
            'password' => 'motdepasse-test',
            'role' => RoleUtilisateur::Administrateur,
            'statut_activation' => StatutActivation::Actif,
        ]);
        $client = Client::create([
            'agence_id' => $agence->id,
            'transitaire_id' => $admin->id,
            'code' => 'CLI-'.$suffixe,
            'nom' => 'Entreprise Exemple',
            'type' => 'entreprise',
            'telephone' => '+228 90000000',
            'contact_nom' => 'Contact Exemple',
            'fonction' => 'Gestion',
            'nif' => 'NIF-TEST-001',
        ]);

        return [$admin, $client];
    }
}
