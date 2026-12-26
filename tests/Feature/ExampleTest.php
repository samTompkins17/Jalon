<?php

namespace Tests\Feature;

// use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    /**
     * A basic test example.
     */
    public function test_guest_sees_the_vitrine_on_the_root(): void
    {
        $response = $this->get('/');

        $response->assertOk()
            ->assertSee('Évitez les surestaries.')
            ->assertSee('Demander une démo agence')
            ->assertSee('Moins de surestaries, moins d’appels, plus de marge.')
            ->assertSee('Transitaire solo')
            ->assertSee('Agence de transit')
            ->assertDontSee('Pour vos clients')
            ->assertDontSee('Portail client')
            ->assertDontSee('0 compte');

        $this->assertSame(11, substr_count($response->getContent(), '<section'));
    }

    public function test_root_redirects_guests_to_login_without_vitrine(): void
    {
        config(['app.vitrine' => false]);

        // Sans vitrine, un visiteur non connecté part vers la connexion.
        $this->get('/')->assertRedirect('/connexion');
    }

    public function test_guest_can_open_the_login_page(): void
    {
        $this->get('/connexion')->assertOk();
    }

    public function test_guest_is_redirected_to_login_from_the_dashboard(): void
    {
        $this->get('/tableau-de-bord')->assertRedirect('/connexion');
    }
}
