<?php

namespace Tests\Feature;

use App\Models\{ActivityLog, Affaire, Client};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesCabinetData;
use Tests\TestCase;

/** Tests de non-régression des anomalies corrigées. */
class CorrectionsTest extends TestCase
{
    use RefreshDatabase, CreatesCabinetData;

    public function test_un_compte_non_mandataire_ne_peut_pas_etre_desactive(): void
    {
        $admin = $this->makeUser('admin');
        $avocat = $this->makeUser('avocat');
        $client = $this->makeClient();
        $this->actingAs($avocat)->patch(route('clients.contacts.toggle', [$client, $admin]))->assertNotFound();
        $this->assertTrue($admin->fresh()->is_active);
    }

    public function test_un_assistant_ne_gere_pas_les_mandataires(): void
    {
        $assistant = $this->makeUser('assistant', ['permissions' => ['clients.edit']]);
        $client = $this->makeClient();
        $this->actingAs($assistant)->post(route('clients.contacts.store', $client), ['prenom' => 'A', 'nom' => 'B', 'email' => 'm@exemple.test'])->assertForbidden();
    }

    public function test_un_associe_peut_etre_responsable_d_une_affaire(): void
    {
        $associe = $this->makeUser('associe');
        $client = $this->makeClient();
        $this->actingAs($associe)->post(route('affaires.store'), ['titre' => 'Dossier', 'client_id' => $client->id, 'avocat_id' => $associe->id,
            'date_ouverture' => now()->toDateString(), 'statut' => 'nouvelle'])->assertSessionHasNoErrors();
        $this->assertSame($associe->id, Affaire::first()->avocat_id);
    }

    public function test_un_stagiaire_ne_voit_que_les_clients_de_ses_affaires(): void
    {
        $this->makeClient(['nom' => 'Confidentiel']);
        $this->actingAs($this->makeUser('stagiaire'))->get(route('clients.index'))->assertOk()->assertDontSee('Confidentiel');
    }

    public function test_un_stagiaire_n_a_aucun_droit_sur_la_facturation(): void
    {
        $this->assertFalse($this->makeUser('stagiaire')->allows('factures.view'));
    }

    public function test_la_facture_suit_le_client_de_la_nouvelle_affaire(): void
    {
        $avocat = $this->makeUser('avocat');
        $a = $this->makeAffaire($avocat, $this->makeClient(), 'A-1');
        $b = $this->makeAffaire($avocat, $this->makeClient(), 'A-2');
        $comptable = $this->makeUser('comptable');
        $f = $this->makeFacture($a, $comptable, 'F-1');
        $this->actingAs($comptable)->put(route('factures.update', $f), ['affaire_id' => $b->id, 'libelle' => 'X', 'type' => 'provision',
            'montant_ht' => 100, 'taux_tva' => 20, 'date_emission' => now()->toDateString(), 'statut' => 'envoyee'])->assertSessionHasNoErrors();
        $this->assertSame($b->client_id, $f->fresh()->client_id);
    }

    public function test_une_facture_annulee_ne_peut_pas_etre_encaissee(): void
    {
        $avocat = $this->makeUser('avocat');
        $comptable = $this->makeUser('comptable');
        $f = $this->makeFacture($this->makeAffaire($avocat, $this->makeClient(), 'A-1'), $comptable, 'F-1', ['statut' => 'annulee']);
        $this->actingAs($comptable)->post(route('factures.encaissements.store', $f), ['date_reglement' => now()->toDateString(), 'mode_paiement' => 'Chèque', 'montant' => 10])->assertStatus(422);
        $this->assertSame(0, $f->encaissements()->count());
    }

    public function test_le_client_ne_voit_pas_les_brouillons(): void
    {
        $avocat = $this->makeUser('avocat');
        [$user, $client] = $this->makePortalClient();
        $f = $this->makeFacture($this->makeAffaire($avocat, $client, 'A-1'), $avocat, 'FA-BROUILLON', ['statut' => 'brouillon']);
        $this->actingAs($user)->get(route('factures.index'))->assertDontSee('FA-BROUILLON');
        $this->actingAs($user)->get(route('factures.show', $f))->assertForbidden();
        $this->actingAs($user)->get(route('dashboard'))->assertDontSee('FA-BROUILLON');
        $this->actingAs($user)->get(route('search', ['q' => 'BROUILLON']))->assertDontSee(route('factures.show', $f));
    }

    public function test_modifier_un_mandataire_ne_cree_pas_de_fiche_client(): void
    {
        $admin = $this->makeUser('admin');
        $contact = $this->makeUser('client');
        $client = $this->makeClient();
        $client->contacts()->attach($contact->id, ['role' => 'mandataire']);
        $this->actingAs($admin)->put(route('users.update', $contact), ['prenom' => 'N', 'nom' => 'M', 'email' => $contact->email, 'role' => 'client', 'is_active' => 1])->assertSessionHasNoErrors();
        $this->assertSame(1, Client::count());
    }

    public function test_un_mandataire_perd_l_acces_quand_la_fiche_est_desactivee(): void
    {
        $contact = $this->makeUser('client');
        $client = $this->makeClient(['is_active' => false]);
        $client->contacts()->attach($contact->id, ['role' => 'mandataire']);
        $this->assertNull($contact->effectiveClientProfile());
    }

    public function test_le_partage_d_un_document_est_journalise(): void
    {
        $avocat = $this->makeUser('avocat');
        $d = $this->makeDocument($this->makeAffaire($avocat, $this->makeClient(), 'A-1'), $avocat, 'Contrat.pdf');
        $this->actingAs($avocat)->patch(route('documents.toggle', $d));
        $this->assertTrue(ActivityLog::where('action', 'Document partagé : :nom')->exists());
    }
}
