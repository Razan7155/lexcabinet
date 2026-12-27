<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesCabinetData;
use Tests\TestCase;

/** Mandataires d'un client : on ne peut (dés)activer que les mandataires de ce client, et seulement si l'on a accès au client. */
class ClientContactTest extends TestCase
{
    use RefreshDatabase, CreatesCabinetData;

    private function mandataire($client)
    {
        $m = $this->makeUser('client');
        $client->contacts()->attach($m->id, ['role' => 'mandataire']);
        return $m;
    }

    public function test_seuls_les_avocats_gerent_les_mandataires_et_jamais_un_autre_compte(): void
    {
        $avocat = $this->makeUser('avocat');
        $admin = $this->makeUser('admin');
        $assistant = $this->makeUser('assistant', ['permissions' => ['clients.edit', 'clients.view', 'affaires.view']]);
        $client = $this->makeClient();
        $assistant->assignedAffaires()->attach($this->makeAffaire($avocat, $client, 'AFF-2026-0001')->id);

        // Un assistant, même affecté au client et autorisé à le modifier, n'a pas la main sur les mandataires.
        $this->actingAs($assistant)->patch(route('clients.contacts.toggle', [$client, $admin]))->assertForbidden();
        // Un avocat ne peut agir que sur les mandataires de ce client : un administrateur ou un confrère sont introuvables.
        $this->actingAs($avocat)->patch(route('clients.contacts.toggle', [$client, $admin]))->assertNotFound();
        $this->actingAs($avocat)->patch(route('clients.contacts.toggle', [$client, $assistant]))->assertNotFound();

        $this->assertTrue($admin->fresh()->is_active);
        $this->assertTrue($assistant->fresh()->is_active);
    }

    public function test_le_mandataire_d_un_autre_client_n_est_pas_modifiable(): void
    {
        $avocat = $this->makeUser('avocat');
        $client = $this->makeClient();
        $autre = $this->makeClient();
        $mandataireAutre = $this->mandataire($autre);

        $this->actingAs($avocat)->patch(route('clients.contacts.toggle', [$client, $mandataireAutre]))->assertNotFound();

        $this->assertTrue($mandataireAutre->fresh()->is_active);
    }

    public function test_un_mandataire_du_client_peut_etre_desactive_puis_reactive(): void
    {
        $avocat = $this->makeUser('avocat');
        $client = $this->makeClient();
        $m = $this->mandataire($client);

        $this->actingAs($avocat)->patch(route('clients.contacts.toggle', [$client, $m]))->assertRedirect();
        $this->assertFalse($m->fresh()->is_active);

        $this->actingAs($avocat)->patch(route('clients.contacts.toggle', [$client, $m]))->assertRedirect();
        $this->assertTrue($m->fresh()->is_active);
    }

    public function test_un_assistant_non_affecte_au_client_est_refuse(): void
    {
        $assistant = $this->makeUser('assistant', ['permissions' => ['clients.edit', 'clients.view']]);
        $client = $this->makeClient();
        $m = $this->mandataire($client);

        $this->actingAs($assistant)->patch(route('clients.contacts.toggle', [$client, $m]))->assertForbidden();
        $this->actingAs($assistant)->post(route('clients.contacts.store', $client), ['prenom' => 'A', 'nom' => 'B', 'email' => 'x@exemple.test'])->assertForbidden();

        $this->assertTrue($m->fresh()->is_active);
    }
}
