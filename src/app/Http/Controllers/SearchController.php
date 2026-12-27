<?php

namespace App\Http\Controllers;

use App\Models\{Affaire, Audience, Client, Document, Facture, User};
use Illuminate\Http\Request;

class SearchController extends Controller
{
    private const NOM_CLIENT = ['nom', 'prenom', 'raison_sociale'];

    /**
     * Chaque mot saisi doit se retrouver dans au moins une des colonnes (ou dans le client lié) :
     * « Karim Alaoui » trouve le prénom Karim + le nom Alaoui, « Atlas Conseil » la raison sociale, etc.
     */
    private function mots($query, array $mots, array $colonnes, bool $parNomClient = false)
    {
        foreach ($mots as $like) {
            $query->where(function ($w) use ($like, $colonnes, $parNomClient) {
                foreach ($colonnes as $c) $w->orWhere($c, 'like', $like);
                if ($parNomClient) $w->orWhereHas('client', function ($c) use ($like) {
                    $c->where(function ($x) use ($like) { foreach (self::NOM_CLIENT as $col) $x->orWhere($col, 'like', $like); });
                });
            });
        }
        return $query;
    }

    public function __invoke(Request $r)
    {
        $s = trim((string) $r->q);
        $u = $r->user();
        $clients = collect(); $affaires = collect(); $documents = collect(); $users = collect(); $factures = collect(); $audiences = collect();
        if ($s !== '') {
            // Les caractères % et _ saisis par l'utilisateur sont cherchés tels quels (et non comme jokers SQL).
            $mots = array_map(
                fn($m) => '%' . str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $m) . '%',
                preg_split('/\s+/u', $s, -1, PREG_SPLIT_NO_EMPTY)
            );

            if ($u->isClient()) {
                $affaires = $this->mots($u->portalAffaires(), $mots, ['reference', 'titre'])->take(10)->get();
                $documents = $this->mots(Document::where('partage_client', true)->whereIn('affaire_id', $u->portalAffaires()->pluck('id')), $mots, ['nom'])->take(10)->get();
                $factures = $this->mots(Facture::with('client')->where('client_id', $u->effectiveClientProfile()?->id ?? 0)->where('statut', '!=', 'brouillon'), $mots, ['numero', 'libelle'])
                    ->latest('date_emission')->take(10)->get();
            } else {
                if ($u->allows('clients.view')) $clients = $this->mots(
                    Client::when($u->isRestrictedToAssignments(), fn($q) => $q->whereHas('affaires', fn($a) => $a->visibleTo($u))),
                    $mots, ['nom', 'prenom', 'raison_sociale', 'ice', 'email', 'telephone'])->take(10)->get();
                if ($u->allows('affaires.view')) $affaires = $this->mots(Affaire::visibleTo($u)->with('client'), $mots, ['reference', 'titre'], true)->take(10)->get();
                if ($u->allows('documents.view')) $documents = $this->mots(Document::whereHas('affaire', fn($a) => $a->visibleTo($u)), $mots, ['nom'])->take(10)->get();
                if ($u->allows('factures.view') && ($u->isComptable() || $u->isAdmin() || $u->isAvocat())) $factures = $this->mots(
                    Facture::with('client')->when($u->role === 'avocat', fn($q) => $q->whereHas('affaire', fn($a) => $a->where('avocat_id', $u->id))),
                    $mots, ['numero', 'libelle'], true)->latest('date_emission')->take(10)->get();
                if ($u->allows('audiences.view')) $audiences = $this->mots(
                    Audience::with('affaire')->whereHas('affaire', fn($a) => $a->visibleTo($u)),
                    $mots, ['lieu', 'description'])->orderByDesc('date_heure')->take(10)->get();
                if ($u->canManageUsers()) $users = $this->mots(User::query(), $mots, ['nom', 'prenom', 'email'])->take(10)->get();
            }
        }
        return view('search.index', compact('s', 'clients', 'affaires', 'documents', 'users', 'factures', 'audiences'));
    }
}
