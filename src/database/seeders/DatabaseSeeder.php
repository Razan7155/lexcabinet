<?php

namespace Database\Seeders;

use App\Models\{Affaire, Audience, Client, Document, Facture, Setting, Suivi, User};
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $pw = 'Password123'; // mot de passe de démonstration pour tous les comptes

        $admin = User::create(['prenom' => 'Razan', 'nom' => 'EL BARKI', 'email' => 'admin@lexcabinet.test', 'password' => $pw, 'role' => 'admin', 'telephone' => '+212 6 11 22 33 44']);
        $avocat = User::create(['prenom' => 'Wissam', 'nom' => 'RAFIQ', 'email' => 'avocat@lexcabinet.test', 'password' => $pw, 'role' => 'avocat', 'telephone' => '+212 6 12 34 56 78']);
        User::create(['prenom' => 'Karim', 'nom' => 'BENNANI', 'email' => 'associe@lexcabinet.test', 'password' => $pw, 'role' => 'associe', 'telephone' => '+212 6 20 11 22 33']);
        $stagiaire = User::create(['prenom' => 'Sara', 'nom' => 'IDRISSI', 'email' => 'stagiaire@lexcabinet.test', 'password' => $pw, 'role' => 'stagiaire', 'telephone' => '+212 6 44 55 66 77']);
        User::create(['prenom' => 'Nadia', 'nom' => 'TAZI', 'email' => 'secretariat@lexcabinet.test', 'password' => $pw, 'role' => 'secretariat', 'telephone' => '+212 6 55 66 77 88']);
        $comptable = User::create(['prenom' => 'Youssef', 'nom' => 'BERRADA', 'email' => 'comptable@lexcabinet.test', 'password' => $pw, 'role' => 'comptable', 'telephone' => '+212 6 66 77 88 99']);
        $assistant = User::create(['prenom' => 'Chaymae', 'nom' => 'LAHMAMA', 'email' => 'assistant@lexcabinet.test', 'password' => $pw, 'role' => 'assistant',
            'permissions' => ['clients.view', 'affaires.view', 'audiences.manage', 'documents.manage']]);
        $uClient = User::create(['prenom' => 'Aya', 'nom' => 'AIT EL HARCH', 'email' => 'client@lexcabinet.test', 'password' => $pw, 'role' => 'client',
            'telephone' => '+212 6 98 76 54 32', 'adresse' => 'Guéliz, Marrakech', 'ville' => 'Marrakech']);

        $razan = Client::create(['user_id' => $uClient->id, 'prenom' => 'Aya', 'nom' => 'AIT EL HARCH', 'email' => $uClient->email, 'telephone' => $uClient->telephone, 'adresse' => 'Guéliz, Marrakech', 'ville' => 'Marrakech']);
        $aya = Client::create(['prenom' => 'Razan', 'nom' => 'EL BARKI', 'email' => 'razan@example.com', 'telephone' => '+212 6 12 34 56 78', 'ville' => 'Marrakech']);
        $karima = Client::create(['prenom' => 'Karima', 'nom' => 'MANSOURI', 'email' => 'k.mansouri@example.com', 'telephone' => '+212 6 00 00 00 00', 'ville' => 'Casablanca']);

        $a1 = Affaire::create(['reference' => 'AFF-2026-014', 'titre' => 'Litige commercial contrat fournisseur', 'description' => 'Contestation du contrat de prestation avec le fournisseur.', 'client_id' => $razan->id, 'avocat_id' => $avocat->id, 'date_ouverture' => '2026-09-15', 'statut' => 'en_cours']);
        $a2 = Affaire::create(['reference' => 'AFF-2026-008', 'titre' => 'Recouvrement de créance', 'client_id' => $razan->id, 'avocat_id' => $avocat->id, 'date_ouverture' => '2026-06-02', 'statut' => 'cloturee']);
        $a3 = Affaire::create(['reference' => 'AFF-2026-015', 'titre' => 'Concurrence déloyale', 'client_id' => $aya->id, 'avocat_id' => $avocat->id, 'date_ouverture' => '2026-10-20', 'statut' => 'nouvelle']);
        Affaire::create(['reference' => 'AFF-2026-003', 'titre' => 'Droit du travail', 'client_id' => $karima->id, 'avocat_id' => $avocat->id, 'date_ouverture' => '2026-03-11', 'statut' => 'suspendue']);

        $assistant->assignedAffaires()->attach([$a1->id, $a3->id]); // l'assistant n'accède qu'à ces affaires
        $stagiaire->assignedAffaires()->attach([$a1->id]); // le stagiaire n'accède qu'à cette affaire, en lecture seule

        Suivi::create(['affaire_id' => $a1->id, 'user_id' => $avocat->id, 'titre' => "Ouverture de l'affaire", 'contenu' => "Enregistrement de l'affaire et affectation de l'avocat responsable.", 'visible_client' => true, 'created_at' => '2026-09-15']);
        Suivi::create(['affaire_id' => $a1->id, 'user_id' => $avocat->id, 'titre' => 'Préparation de la réponse', 'contenu' => 'Élaboration des documents préliminaires et finalisation du dossier.', 'visible_client' => true, 'created_at' => '2026-11-04']);
        Suivi::create(['affaire_id' => $a1->id, 'user_id' => $avocat->id, 'titre' => 'Note stratégique', 'contenu' => 'Stratégie de négociation (usage interne).', 'visible_client' => false]);

        Audience::create(['affaire_id' => $a1->id, 'type' => 'audience', 'date_heure' => now()->addDays(10)->setTime(10, 30), 'lieu' => 'Tribunal de Commerce — Salle 3', 'description' => 'Audience de plaidoirie pour le fond', 'visible_client' => true]);
        Audience::create(['affaire_id' => $a1->id, 'type' => 'audience', 'date_heure' => now()->addDays(24)->setTime(14, 0), 'lieu' => 'Tribunal de Commerce — Salle 3', 'description' => 'Audience de plaidoirie', 'visible_client' => true]);
        Audience::create(['affaire_id' => $a3->id, 'type' => 'echeance', 'date_heure' => now()->addDays(12)->setTime(9, 0), 'lieu' => 'Greffe', 'description' => 'Dépôt des conclusions', 'visible_client' => false]);

        foreach ([[$a1, 'Contrat_de_prestation_v2.pdf', 'Contrat', true], [$a1, 'Mise_en_demeure_signee.pdf', 'Courrier officiel', true], [$a1, 'Notes_internes_strategie.pdf', 'Note interne', false]] as [$aff, $nom, $cat, $share]) {
            $path = "documents/{$aff->id}/" . $nom;
            Storage::disk('local')->put($path, $this->pdf($nom));
            Document::create(['affaire_id' => $aff->id, 'user_id' => $avocat->id, 'nom' => $nom, 'categorie' => $cat, 'chemin' => $path, 'mime' => 'application/pdf',
                'taille' => Storage::disk('local')->size($path), 'partage_client' => $share, 'partage_le' => $share ? now()->subDays(8) : null]);
        }

        Setting::put('cabinet_nom', 'LexCabinet');
        // Un mandataire pour le client entreprise (personne morale) : Aya accède au même dossier que Razan, en plus de son propre compte client.
        // Razan devient la titulaire d'un client "personne morale" ; Mehdi y accède comme mandataire (lecture seule).
        $razan->update(['personne_morale' => true, 'raison_sociale' => 'Société Atlas SARL', 'ice' => '001928374000054', 'siege_social' => 'Boulevard Mohammed V, Marrakech']);
        $razan->contacts()->attach($uClient->id, ['role' => 'titulaire', 'fonction' => 'Directrice Générale']);
        $mandataire = User::create(['prenom' => 'Mehdi', 'nom' => 'FASSI', 'email' => 'mandataire@lexcabinet.test', 'password' => $pw, 'role' => 'client', 'must_change_password' => false]);
        $razan->contacts()->attach($mandataire->id, ['role' => 'mandataire', 'fonction' => 'Juriste interne']);

        $f1 = Facture::create(['numero' => 'FA-2026-0001', 'affaire_id' => $a1->id, 'client_id' => $razan->id, 'libelle' => 'Honoraires — ouverture et instruction du dossier', 'type' => 'honoraires_forfait', 'montant_ht' => 8000, 'taux_tva' => 20, 'date_emission' => '2026-10-01', 'date_echeance' => '2026-10-31', 'statut' => 'envoyee', 'cree_par' => $comptable->id]);
        Facture::create(['numero' => 'FA-2026-0002', 'affaire_id' => $a2->id, 'client_id' => $razan->id, 'libelle' => 'Honoraires — recouvrement de créance', 'type' => 'honoraires_forfait', 'montant_ht' => 4500, 'taux_tva' => 20, 'date_emission' => '2026-06-15', 'date_echeance' => '2026-07-15', 'statut' => 'payee', 'cree_par' => $comptable->id])
            ->encaissements()->create(['date_reglement' => '2026-07-10', 'mode_paiement' => 'Virement bancaire', 'reference' => 'VIR-884920', 'montant' => 5400, 'cree_par' => $comptable->id]);
        $f1->encaissements()->create(['date_reglement' => '2026-12-02', 'mode_paiement' => 'Virement bancaire', 'reference' => 'VIR-991021', 'montant' => 4000, 'cree_par' => $comptable->id]);

        Setting::put('langue_defaut', 'fr');
    }

    /** Génère un petit PDF valide d'une page (données de démonstration). */
    private function pdf(string $title): string
    {
        $text = str_replace(['(', ')', '\\'], ['\\(', '\\)', '\\\\'], 'Document de demonstration : ' . $title);
        $stream = "BT /F1 16 Tf 60 760 Td ($text) Tj ET";
        $objs = [
            '<< /Type /Catalog /Pages 2 0 R >>',
            '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
            '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Contents 4 0 R /Resources << /Font << /F1 5 0 R >> >> >>',
            '<< /Length ' . strlen($stream) . " >>\nstream\n$stream\nendstream",
            '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>',
        ];
        $out = "%PDF-1.4\n"; $offsets = [];
        foreach ($objs as $i => $o) { $offsets[] = strlen($out); $out .= ($i + 1) . " 0 obj\n$o\nendobj\n"; }
        $xref = strlen($out);
        $out .= "xref\n0 " . (count($objs) + 1) . "\n0000000000 65535 f \n";
        foreach ($offsets as $off) $out .= sprintf("%010d 00000 n \n", $off);
        return $out . "trailer\n<< /Size " . (count($objs) + 1) . " /Root 1 0 R >>\nstartxref\n$xref\n%%EOF";
    }
}
