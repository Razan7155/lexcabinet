<?php

namespace Tests\Concerns;

use App\Models\{Affaire, Client, Document, Encaissement, Facture, User};

/** Fabrique de données minimales pour les tests (pas de factories : le projet n'en utilise pas). */
trait CreatesCabinetData
{
    private int $seq = 0;

    protected function makeUser(string $role, array $extra = []): User
    {
        $n = ++$this->seq;
        return User::create(array_merge([
            'prenom' => ucfirst($role), 'nom' => "Testeur$n", 'email' => "$role$n@lexcabinet.test",
            'password' => 'Password123', 'role' => $role, 'is_active' => true, 'must_change_password' => false,
        ], $extra));
    }

    protected function makeClient(array $extra = []): Client
    {
        $n = ++$this->seq;
        return Client::create(array_merge(['prenom' => 'Prenom' . $n, 'nom' => 'Nom' . $n, 'email' => "client$n@exemple.test"], $extra));
    }

    /** Client + compte portail (utilisateur de rôle « client » rattaché à la fiche). */
    protected function makePortalClient(array $extra = []): array
    {
        $user = $this->makeUser('client');
        $client = $this->makeClient($extra + ['user_id' => $user->id]);
        return [$user, $client];
    }

    protected function makeAffaire(User $avocat, Client $client, string $reference, string $titre = 'Litige commercial'): Affaire
    {
        return Affaire::create([
            'reference' => $reference, 'titre' => $titre, 'client_id' => $client->id, 'avocat_id' => $avocat->id,
            'date_ouverture' => now()->toDateString(), 'statut' => 'en_cours',
        ]);
    }

    protected function makeFacture(Affaire $affaire, User $auteur, string $numero, array $extra = []): Facture
    {
        return Facture::create(array_merge([
            'numero' => $numero, 'affaire_id' => $affaire->id, 'client_id' => $affaire->client_id, 'libelle' => 'Honoraires de plaidoirie',
            'type' => 'honoraires_forfait', 'montant_ht' => 1000, 'taux_tva' => 20,
            'date_emission' => now()->toDateString(), 'statut' => 'envoyee', 'cree_par' => $auteur->id,
        ], $extra));
    }

    protected function makeEncaissement(Facture $facture, User $auteur, float $montant): Encaissement
    {
        return Encaissement::create([
            'facture_id' => $facture->id, 'date_reglement' => now()->toDateString(), 'mode_paiement' => 'Virement bancaire',
            'reference' => 'VIR-001', 'montant' => $montant, 'cree_par' => $auteur->id,
        ]);
    }

    protected function makeDocument(Affaire $affaire, User $auteur, string $nom, bool $partage = false): Document
    {
        return Document::create([
            'affaire_id' => $affaire->id, 'user_id' => $auteur->id, 'nom' => $nom, 'categorie' => 'Contrat',
            'chemin' => 'documents/test.pdf', 'mime' => 'application/pdf', 'taille' => 1024,
            'partage_client' => $partage, 'partage_le' => $partage ? now() : null,
        ]);
    }
}
