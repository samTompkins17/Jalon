<?php

namespace Tests\Feature;

use App\Enums\RoleUtilisateur;
use App\Models\User;
use Tests\TestCase;

class AdministrationPlateformeTest extends TestCase
{
    public function test_guest_is_redirected_from_platform_administration(): void
    {
        $this->get('/plateforme')->assertRedirect('/connexion');
    }

    public function test_agency_administrator_cannot_open_platform_administration(): void
    {
        $utilisateur = new User;
        $utilisateur->forceFill([
            'role' => RoleUtilisateur::Administrateur,
            'est_super_admin' => false,
        ]);

        $this->actingAs($utilisateur)
            ->get('/plateforme')
            ->assertForbidden();
    }

    public function test_super_admin_is_sent_to_the_platform_console(): void
    {
        $utilisateur = new User;
        $utilisateur->forceFill([
            'role' => RoleUtilisateur::Administrateur,
            'est_super_admin' => true,
        ]);

        $this->actingAs($utilisateur)
            ->get('/')
            ->assertRedirect('/plateforme/tableau-de-bord');
    }

    public function test_super_admin_can_open_the_platform_console(): void
    {
        $utilisateur = new User;
        $utilisateur->forceFill([
            'id' => 999999,
            'nom' => 'Administration plateforme',
            'role' => RoleUtilisateur::Administrateur,
            'est_super_admin' => true,
        ]);

        $this->actingAs($utilisateur)
            ->get('/plateforme')
            ->assertOk()
            ->assertSee('Demandes d’agence')
            ->assertSee('Toutes les agences');
    }

    public function test_super_admin_can_open_demo_requests_page(): void
    {
        $utilisateur = new User;
        $utilisateur->forceFill([
            'id' => 999999,
            'nom' => 'Administration plateforme',
            'role' => RoleUtilisateur::Administrateur,
            'est_super_admin' => true,
        ]);

        $this->actingAs($utilisateur)
            ->get('/plateforme/demos')
            ->assertOk()
            ->assertSee('Demandes de démonstration');
    }

    public function test_agency_administrator_cannot_open_demo_requests_page(): void
    {
        $utilisateur = new User;
        $utilisateur->forceFill([
            'role' => RoleUtilisateur::Administrateur,
            'est_super_admin' => false,
        ]);

        $this->actingAs($utilisateur)
            ->get('/plateforme/demos')
            ->assertForbidden();
    }

    public function test_super_admin_can_bulk_refuse_pending_requests(): void
    {
        $utilisateur = new User;
        $utilisateur->forceFill([
            'nom' => 'Admin lot',
            'email' => 'admin-lot-'.\Illuminate\Support\Str::uuid().'@example.test',
            'password' => 'motdepasse',
            'role' => RoleUtilisateur::Administrateur,
            'statut_activation' => \App\Enums\StatutActivation::Actif,
            'est_super_admin' => true,
        ])->save();

        $demandes = collect(range(1, 2))->map(fn (int $i) => \App\Models\DemandeAgence::create([
            'nom_agence' => 'Agence lot '.$i,
            'nom_contact' => 'Contact '.$i,
            'email' => 'lot-'.$i.'-'.\Illuminate\Support\Str::uuid().'@example.test',
            'telephone' => '+228 90 00 00 0'.$i,
            'statut' => 'en_attente',
        ]));

        $this->actingAs($utilisateur)
            ->post('/plateforme/demandes/lot', [
                'ids' => $demandes->pluck('id')->all(),
                'action' => 'refuser',
                'motif_refus' => 'Dossier incomplet',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('demandes_agence', [
            'id' => $demandes->first()->id,
            'statut' => 'refusee',
            'motif_refus' => 'Dossier incomplet',
        ]);
    }
}
