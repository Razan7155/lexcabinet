<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesCabinetData;
use Tests\TestCase;

/** Génération du PDF de facture, feuille de style dédiée et contrôle d'accès. */
class FacturePdfTest extends TestCase
{
    use RefreshDatabase, CreatesCabinetData;

    private function scenario(): array
    {
        $avocat = $this->makeUser('avocat');
        $comptable = $this->makeUser('comptable');
        [$clientUser, $client] = $this->makePortalClient();
        $affaire = $this->makeAffaire($avocat, $client, 'AFF-2026-0001');
        $facture = $this->makeFacture($affaire, $comptable, 'FA-2026-0001');
        return compact('avocat', 'comptable', 'clientUser', 'client', 'affaire', 'facture');
    }

    public function test_le_comptable_recoit_un_vrai_pdf(): void
    {
        ['comptable' => $c, 'facture' => $f] = $this->scenario();

        $r = $this->actingAs($c)->get(route('factures.pdf', $f));

        $r->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringStartsWith('%PDF-', $r->getContent());
        $this->assertStringContainsString('inline', $r->headers->get('Content-Disposition'));
        $this->assertStringContainsString('Facture-FA-2026-0001.pdf', $r->headers->get('Content-Disposition'));
    }

    public function test_le_parametre_telecharger_force_le_telechargement(): void
    {
        ['comptable' => $c, 'facture' => $f] = $this->scenario();

        $r = $this->actingAs($c)->get(route('factures.pdf', $f) . '?telecharger=1');

        $r->assertOk();
        $this->assertStringContainsString('attachment', $r->headers->get('Content-Disposition'));
    }

    public function test_le_pdf_est_genere_en_arabe_et_en_anglais(): void
    {
        ['comptable' => $c, 'facture' => $f] = $this->scenario();

        foreach (['ar', 'en'] as $locale) {
            $r = $this->actingAs($c)->withSession(['locale' => $locale])->get(route('factures.pdf', $f));
            $r->assertOk()->assertHeader('Content-Type', 'application/pdf');
            $this->assertStringStartsWith('%PDF-', $r->getContent(), "PDF invalide pour la langue $locale");
        }
    }

    public function test_le_pdf_d_une_facture_partiellement_payee_est_genere(): void
    {
        ['comptable' => $c, 'facture' => $f] = $this->scenario();
        $this->makeEncaissement($f, $c, 500);

        $this->actingAs($c)->get(route('factures.pdf', $f))->assertOk()->assertHeader('Content-Type', 'application/pdf');
    }

    public function test_le_client_telecharge_sa_facture_mais_pas_celle_d_un_autre(): void
    {
        ['clientUser' => $cu, 'facture' => $f, 'avocat' => $avocat, 'comptable' => $comptable] = $this->scenario();
        [, $autreClient] = $this->makePortalClient();
        $autreFacture = $this->makeFacture($this->makeAffaire($avocat, $autreClient, 'AFF-2026-0002'), $comptable, 'FA-2026-0002');

        $this->actingAs($cu)->get(route('factures.pdf', $f))->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->actingAs($cu)->get(route('factures.pdf', $autreFacture))->assertForbidden();
    }

    public function test_l_avocat_n_accede_qu_aux_factures_de_ses_affaires(): void
    {
        ['avocat' => $avocat, 'facture' => $f, 'comptable' => $comptable, 'client' => $client] = $this->scenario();
        $confrere = $this->makeUser('avocat');
        $factureConfrere = $this->makeFacture($this->makeAffaire($confrere, $client, 'AFF-2026-0003'), $comptable, 'FA-2026-0003');

        $this->actingAs($avocat)->get(route('factures.pdf', $f))->assertOk();
        $this->actingAs($avocat)->get(route('factures.pdf', $factureConfrere))->assertForbidden();
    }

    public function test_les_roles_sans_acces_a_la_facturation_sont_refuses(): void
    {
        ['facture' => $f] = $this->scenario();

        foreach (['secretariat', 'assistant', 'stagiaire'] as $role) {
            $this->actingAs($this->makeUser($role))->get(route('factures.pdf', $f))->assertForbidden();
        }
    }

    public function test_un_visiteur_non_connecte_est_redirige_vers_la_connexion(): void
    {
        ['facture' => $f] = $this->scenario();

        $this->get(route('factures.pdf', $f))->assertRedirect(route('login'));
    }

    public function test_la_fiche_facture_pointe_vers_le_pdf(): void
    {
        ['comptable' => $c, 'facture' => $f] = $this->scenario();

        $this->actingAs($c)->get(route('factures.show', $f))->assertOk()->assertSee(route('factures.pdf', $f), false);
    }

    public function test_le_document_facture_affiche_les_montants_et_charge_la_feuille_de_style(): void
    {
        ['comptable' => $c, 'facture' => $f] = $this->scenario();
        $this->makeEncaissement($f, $c, 500);
        $f->load(['affaire.avocat', 'client', 'encaissements']);

        $html = view('factures.document', [
            'facture' => $f, 'css' => null,
            'cabinet' => ['nom' => 'Cabinet Test', 'email' => 'contact@cabinet.test', 'telephone' => '0522000000', 'adresse' => '1 rue de la Justice'],
        ])->render();

        $this->assertStringContainsString('FA-2026-0001', $html);
        $this->assertStringContainsString('Cabinet Test', $html);
        $this->assertStringContainsString('1 000,00', $html);   // HT
        $this->assertStringContainsString('1 200,00', $html);   // TTC (TVA 20 %)
        $this->assertStringContainsString('200,00', $html);     // montant de la TVA
        $this->assertStringContainsString('500,00', $html);     // montant réglé
        $this->assertStringContainsString('700,00', $html);     // reste à payer
        $this->assertStringContainsString('css/facture.css', $html);
    }

    public function test_le_document_facture_integre_le_css_pour_le_pdf(): void
    {
        ['facture' => $f] = $this->scenario();
        $f->load(['affaire.avocat', 'client', 'encaissements']);

        $html = view('factures.document', [
            'facture' => $f, 'css' => '.marqueur-css{color:#123456}',
            'cabinet' => ['nom' => 'Cabinet Test', 'email' => null, 'telephone' => null, 'adresse' => null],
        ])->render();

        $this->assertStringContainsString('.marqueur-css{color:#123456}', $html);
        $this->assertStringNotContainsString('css/facture.css', $html);
    }

    public function test_la_feuille_de_style_des_factures_existe(): void
    {
        $css = file_get_contents(public_path('css/facture.css'));

        foreach (['table.entete', 'table.lignes', 'table.totaux', 'body.rtl', '.pied'] as $selecteur) {
            $this->assertStringContainsString($selecteur, $css);
        }
    }
}
