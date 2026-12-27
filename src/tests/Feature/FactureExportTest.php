<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesCabinetData;
use Tests\TestCase;

/** Export CSV des factures : fichier réellement exploitable dans Excel. */
class FactureExportTest extends TestCase
{
    use RefreshDatabase, CreatesCabinetData;

    private function csv($response): string
    {
        return $response->streamedContent();
    }

    public function test_le_comptable_telecharge_un_csv_lisible_dans_excel(): void
    {
        $avocat = $this->makeUser('avocat');
        $comptable = $this->makeUser('comptable');
        $client = $this->makeClient(['prenom' => 'Karim', 'nom' => 'Alaoui']);
        $f = $this->makeFacture($this->makeAffaire($avocat, $client, 'AFF-2026-0001'), $comptable, 'FA-2026-0001');
        $this->makeEncaissement($f, $comptable, 500);

        $r = $this->actingAs($comptable)->get(route('factures.export'));

        $r->assertOk();
        $this->assertStringContainsString('text/csv', $r->headers->get('Content-Type'));
        $this->assertStringContainsString('attachment', $r->headers->get('Content-Disposition'));
        $csv = $this->csv($r);
        $this->assertStringStartsWith("\xEF\xBB\xBF", $csv, 'BOM UTF-8 manquant : Excel affichera mal les accents');
        $this->assertStringContainsString('Numéro;', $csv);                       // séparateur « ; »
        $this->assertStringContainsString('FA-2026-0001;', $csv);
        $this->assertStringContainsString('Karim Alaoui', $csv);
        $this->assertStringContainsString(';1000,00;20,00;200,00;1200,00;500,00;700,00;', $csv); // HT;TVA %;TVA;TTC;réglé;reste
        $this->assertStringContainsString('TOTAL;', $csv);
    }

    public function test_le_filtre_par_statut_est_respecte(): void
    {
        $avocat = $this->makeUser('avocat');
        $comptable = $this->makeUser('comptable');
        $affaire = $this->makeAffaire($avocat, $this->makeClient(), 'AFF-2026-0001');
        $this->makeFacture($affaire, $comptable, 'FA-2026-0001', ['statut' => 'payee']);
        $this->makeFacture($affaire, $comptable, 'FA-2026-0002', ['statut' => 'envoyee']);

        $csv = $this->csv($this->actingAs($comptable)->get(route('factures.export', ['statut' => 'payee'])));

        $this->assertStringContainsString('FA-2026-0001', $csv);
        $this->assertStringNotContainsString('FA-2026-0002', $csv);
    }

    public function test_les_formules_sont_neutralisees(): void
    {
        $avocat = $this->makeUser('avocat');
        $comptable = $this->makeUser('comptable');
        $affaire = $this->makeAffaire($avocat, $this->makeClient(), 'AFF-2026-0001');
        $this->makeFacture($affaire, $comptable, 'FA-2026-0001', ['libelle' => '=1+1']);

        $csv = $this->csv($this->actingAs($comptable)->get(route('factures.export')));

        $this->assertStringContainsString("'=1+1", $csv);
    }

    public function test_l_avocat_et_le_client_ne_peuvent_pas_exporter(): void
    {
        [$clientUser] = $this->makePortalClient();

        $this->actingAs($this->makeUser('avocat'))->get(route('factures.export'))->assertForbidden();
        $this->actingAs($clientUser)->get(route('factures.export'))->assertForbidden();
    }
}
