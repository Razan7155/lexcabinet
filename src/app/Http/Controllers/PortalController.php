<?php

namespace App\Http\Controllers;

use App\Models\{Affaire, Audience, Document};
use Illuminate\Http\Request;

/** Espace personnel du client : chaque requête est limitée à ses propres affaires et aux éléments publiés. */
class PortalController extends Controller
{
    public function affaires(Request $r)
    {
        $affaires = auth()->user()->portalAffaires()->with('avocat')
            ->when($r->q, fn($q, $s) => $q->where(fn($w) => $w->where('reference', 'like', "%$s%")->orWhere('titre', 'like', "%$s%")))
            ->when($r->statut, fn($q, $s) => $q->where('statut', $s))
            ->latest('date_ouverture')->get();
        return view('portal.affaires', compact('affaires'));
    }

    public function affaire(Affaire $affaire)
    {
        abort_unless($affaire->client_id === auth()->user()->effectiveClientProfile()?->id, 404);
        return view('portal.affaire', [
            'affaire' => $affaire->load('avocat'),
            'suivis' => $affaire->suivis()->where('visible_client', true)->get(),
            'audiences' => $affaire->audiences()->where('visible_client', true)->where('date_heure', '>=', now())->get(),
            'documents' => $affaire->documents()->where('partage_client', true)->get(),
        ]);
    }

    public function audiences(Request $r)
    {
        $passees = $r->query('periode') === 'passees';
        $ids = auth()->user()->portalAffaires()->pluck('id');
        $audiences = Audience::with('affaire')->whereIn('affaire_id', $ids)->where('visible_client', true)
            ->when($passees, fn($q) => $q->where('date_heure', '<', now())->orderByDesc('date_heure'), fn($q) => $q->where('date_heure', '>=', now())->orderBy('date_heure'))
            ->get();
        return view('portal.audiences', compact('audiences', 'passees'));
    }

    public function documents(Request $r)
    {
        $affaires = auth()->user()->portalAffaires()->get();
        $documents = Document::with('affaire')->whereIn('affaire_id', $affaires->pluck('id'))->where('partage_client', true)
            ->when($r->q, fn($q, $s) => $q->where('nom', 'like', "%$s%"))
            ->when($r->affaire_id, fn($q, $a) => $q->where('affaire_id', $a))
            ->when($r->categorie, fn($q, $c) => $q->where('categorie', $c))
            ->latest('partage_le')->get();
        return view('portal.documents', compact('documents', 'affaires'));
    }

    public function document(Document $document)
    {
        abort_unless($document->partage_client && $document->affaire->client_id === auth()->user()->effectiveClientProfile()?->id, 404);
        return view('portal.document', ['document' => $document->load(['affaire', 'auteur'])]);
    }
}
