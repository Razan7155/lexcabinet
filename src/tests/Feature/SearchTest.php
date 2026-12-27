<?php

namespace Tests\Feature;

use App\Models\Audience;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesCabinetData;
use Tests\TestCase;

/** Barre de recherche de l'en-tête (route « search ») : résultats par rôle et par droits. */
class SearchTest extends TestCase
{
    use RefreshDatabase, CreatesCabinetData;

    private function search(\App\Models\User $u, string $q)
    {
        return $this->actingAs($u)->get(route('search', ['q' => $q]));
    }

    public function test_un_visiteur_non_connecte_est_redirige(): void
    {
        $this->get(route('search', ['q' => 'x']))->assertRedirect(route('login'));
    }

    public function test_une_recherche_vide_ne_provoque_pas_d_erreur(): void
    {
        foreach (['admin', 'avocat', 'comptable', 'secretariat', 'client'] as $role) {
            $this->search($this->makeUser($role), '')->assertOk();
        }
    }

    public function test_l_avocat_trouve_un_client_societe_par_raison_sociale_et_par_ice(): void
    {
        $avocat = $this->makeUser('avocat');
        $this->makeClient(['personne_morale' => true, 'raison_sociale' => 'Atlas Conseil Group', 'ice' => '001234567000089']);

        $this->search($avocat, 'Atlas Conseil')->assertOk()->assertSee('Atlas Conseil Group');
        $this->search($avocat, '001234567')->assertOk()->assertSee('Atlas Conseil Group');
    }

    public function test_l_avocat_trouve_un_client_particulier_et_une_affaire(): void
    {
        $avocat = $this->makeUser('avocat');
        $client = $this->makeClient(['prenom' => 'Karim', 'nom' => 'Alaoui']);
        $this->makeAffaire($avocat, $client, 'AFF-2026-0042', 'Succession Alaoui');

        $this->search($avocat, 'Alaoui')->assertSee('Karim Alaoui')->assertSee('AFF-2026-0042');
        $this->search($avocat, 'AFF-2026-0042')->assertSee('Succession Alaoui');
    }

    public function test_les_caracteres_joker_sont_recherches_litteralement(): void
    {
        $avocat = $this->makeUser('avocat');
        $this->makeClient(['prenom' => 'Alpha', 'nom' => 'Premier']);
        $this->makeClient(['prenom' => 'Beta', 'nom' => 'Second']);

        foreach (['%', '_'] as $q) {
            $this->search($avocat, $q)->assertOk()->assertDontSee('Alpha Premier')->assertDontSee('Beta Second')->assertSee('Aucun résultat');
        }
    }

    public function test_l_avocat_ne_voit_que_les_factures_de_ses_propres_affaires(): void
    {
        $avocat = $this->makeUser('avocat');
        $confrere = $this->makeUser('avocat');
        $comptable = $this->makeUser('comptable');
        $client = $this->makeClient();
        $this->makeFacture($this->makeAffaire($avocat, $client, 'AFF-2026-0001'), $comptable, 'FA-2026-0001');
        $this->makeFacture($this->makeAffaire($confrere, $client, 'AFF-2026-0002'), $comptable, 'FA-2026-0002');

        $this->search($avocat, 'FA-2026')->assertOk()->assertSee('FA-2026-0001')->assertDontSee('FA-2026-0002');
    }

    public function test_le_comptable_trouve_les_factures_mais_n_a_pas_acces_aux_clients(): void
    {
        $comptable = $this->makeUser('comptable');
        $avocat = $this->makeUser('avocat');
        $client = $this->makeClient(['prenom' => 'Zahra', 'nom' => 'Tazi']);
        $facture = $this->makeFacture($this->makeAffaire($avocat, $client, 'AFF-2026-0001'), $comptable, 'FA-2026-0001');

        $r = $this->search($comptable, 'FA-2026-0001');
        $r->assertOk()->assertSee('FA-2026-0001')->assertSee(route('factures.show', $facture), false);
        $r->assertDontSee('<h3>Clients</h3>', false)->assertDontSee('<h3>Affaires</h3>', false);

        // La recherche par nom de client retrouve aussi ses factures.
        $this->search($comptable, 'Tazi')->assertSee('FA-2026-0001');
    }

    public function test_le_secretariat_trouve_les_audiences(): void
    {
        $secretariat = $this->makeUser('secretariat');
        $avocat = $this->makeUser('avocat');
        $affaire = $this->makeAffaire($avocat, $this->makeClient(), 'AFF-2026-0077');
        $audience = Audience::create([
            'affaire_id' => $affaire->id, 'type' => 'audience', 'date_heure' => now()->addDays(3),
            'lieu' => 'Tribunal de Commerce de Casablanca', 'statut' => 'confirmee',
        ]);

        $this->search($secretariat, 'Commerce')->assertOk()->assertSee('AFF-2026-0077')->assertSee(route('audiences.edit', $audience), false);
    }

    public function test_le_personnel_trouve_les_documents_avec_le_lien_de_la_visionneuse(): void
    {
        $avocat = $this->makeUser('avocat');
        $affaire = $this->makeAffaire($avocat, $this->makeClient(), 'AFF-2026-0001');
        $doc = $this->makeDocument($affaire, $avocat, 'Contrat de bail commercial');

        $this->search($avocat, 'bail commercial')->assertOk()->assertSee('Contrat de bail commercial')->assertSee(route('documents.show', $doc), false);
    }

    public function test_l_assistant_ne_trouve_que_les_documents_des_affaires_affectees(): void
    {
        $avocat = $this->makeUser('avocat');
        $assistant = $this->makeUser('assistant', ['permissions' => ['documents.manage', 'affaires.view', 'clients.view']]);
        $affaire = $this->makeAffaire($avocat, $this->makeClient(), 'AFF-2026-0001');
        $this->makeDocument($affaire, $avocat, 'Note confidentielle');

        $this->search($assistant, 'confidentielle')->assertOk()->assertDontSee('Note confidentielle');

        $assistant->assignedAffaires()->attach($affaire->id);
        $this->search($assistant, 'confidentielle')->assertOk()->assertSee('Note confidentielle');
    }

    public function test_le_client_ne_voit_que_ses_propres_donnees(): void
    {
        $avocat = $this->makeUser('avocat');
        $comptable = $this->makeUser('comptable');
        [$clientUser, $client] = $this->makePortalClient();
        [, $autre] = $this->makePortalClient();

        $mienne = $this->makeAffaire($avocat, $client, 'AFF-2026-0100', 'Dossier Mien');
        $autreAffaire = $this->makeAffaire($avocat, $autre, 'AFF-2026-0200', 'Dossier Autrui');
        $this->makeFacture($mienne, $comptable, 'FA-2026-0100');
        $this->makeFacture($autreAffaire, $comptable, 'FA-2026-0200');
        $this->makeDocument($mienne, $avocat, 'Piece partagee', true);
        $this->makeDocument($mienne, $avocat, 'Piece interne', false);
        $this->makeDocument($autreAffaire, $avocat, 'Piece partagee autrui', true);

        $r = $this->search($clientUser, 'Piece');
        $r->assertOk()->assertSee('Piece partagee')->assertDontSee('Piece interne')->assertDontSee('Piece partagee autrui');

        $this->search($clientUser, 'AFF-2026')->assertSee('AFF-2026-0100')->assertDontSee('AFF-2026-0200');
        $this->search($clientUser, 'FA-2026')->assertSee('FA-2026-0100')->assertDontSee('FA-2026-0200');
    }

    public function test_l_administrateur_trouve_les_utilisateurs_mais_un_avocat_non(): void
    {
        $admin = $this->makeUser('admin');
        $avocat = $this->makeUser('avocat');
        $this->makeUser('assistant', ['nom' => 'Zerhouni']);

        $this->search($admin, 'Zerhouni')->assertOk()->assertSee('Zerhouni');
        $this->search($avocat, 'Zerhouni')->assertOk()->assertDontSee('<h3>Utilisateurs</h3>', false);
    }

    public function test_la_page_de_resultats_reaffiche_la_requete_dans_la_barre(): void
    {
        $avocat = $this->makeUser('avocat');

        $this->search($avocat, 'dossier')->assertOk()->assertSee('value="dossier"', false);
    }

    public function test_un_nom_complet_prenom_et_nom_est_trouve(): void
    {
        $avocat = $this->makeUser('avocat');
        $this->makeClient(['prenom' => 'Karim', 'nom' => 'Alaoui']);

        $this->search($avocat, 'Karim Alaoui')->assertOk()->assertSee('Karim Alaoui');
        $this->search($avocat, 'alaoui karim')->assertOk()->assertSee('Karim Alaoui');
    }

    public function test_l_administrateur_trouve_un_utilisateur_par_son_nom_complet(): void
    {
        $admin = $this->makeUser('admin');
        $this->makeUser('assistant', ['prenom' => 'Razan', 'nom' => 'Barkizi']);

        $this->search($admin, 'Razan Barkizi')->assertOk()->assertSee('Razan Barkizi');
    }

    public function test_l_administrateur_trouve_clients_et_affaires(): void
    {
        $admin = $this->makeUser('admin');
        $avocat = $this->makeUser('avocat');
        $client = $this->makeClient(['prenom' => 'Samira', 'nom' => 'Benani']);
        $this->makeAffaire($avocat, $client, 'AFF-2026-0099', 'Divorce');

        $this->search($admin, 'Samira Benani')->assertOk()->assertSee('Samira Benani')->assertSee('AFF-2026-0099');
        $this->search($admin, 'Divorce')->assertOk()->assertSee('AFF-2026-0099');
    }

    public function test_les_affaires_sont_trouvees_par_le_nom_du_client(): void
    {
        $avocat = $this->makeUser('avocat');
        $client = $this->makeClient(['prenom' => 'Youssef', 'nom' => 'Chraibi']);
        $this->makeAffaire($avocat, $client, 'AFF-2026-0123', 'Recouvrement');

        $this->search($avocat, 'Chraibi Recouvrement')->assertOk()->assertSee('AFF-2026-0123');
    }
}
