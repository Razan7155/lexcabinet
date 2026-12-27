<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesCabinetData;
use Tests\TestCase;

/** L'avocat associé est un avocat : il peut être responsable d'une affaire. */
class AffaireResponsableTest extends TestCase
{
    use RefreshDatabase, CreatesCabinetData;

    public function test_l_associe_apparait_dans_la_liste_des_responsables(): void
    {
        $associe = $this->makeUser('associe', ['prenom' => 'Salma', 'nom' => 'Fassi']);

        $this->actingAs($associe)->get(route('affaires.create'))->assertOk()->assertSee('Salma Fassi');
    }

    public function test_une_affaire_peut_etre_confiee_a_l_associe(): void
    {
        $associe = $this->makeUser('associe');
        $client = $this->makeClient();

        $this->actingAs($associe)->post(route('affaires.store'), [
            'titre' => 'Litige commercial', 'client_id' => $client->id, 'avocat_id' => $associe->id,
            'date_ouverture' => '2026-12-20', 'statut' => 'nouvelle',
        ])->assertRedirect();

        $this->assertDatabaseHas('affaires', ['titre' => 'Litige commercial', 'avocat_id' => $associe->id]);
    }

    public function test_un_non_avocat_ne_peut_pas_etre_responsable(): void
    {
        $associe = $this->makeUser('associe');
        $assistant = $this->makeUser('assistant');
        $client = $this->makeClient();

        $this->actingAs($associe)->post(route('affaires.store'), [
            'titre' => 'Dossier', 'client_id' => $client->id, 'avocat_id' => $assistant->id,
            'date_ouverture' => '2026-12-20', 'statut' => 'nouvelle',
        ])->assertSessionHasErrors('avocat_id');
    }
}
