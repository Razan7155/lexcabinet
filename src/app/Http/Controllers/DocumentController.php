<?php

namespace App\Http\Controllers;

use App\Models\{ActivityLog, Affaire, Document};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class DocumentController extends Controller
{
    public function index(Request $r)
    {
        $documents = Document::with('affaire')->whereIn('affaire_id', Affaire::visibleTo(auth()->user())->select('id'))
            ->when($r->q, fn($q, $s) => $q->where('nom', 'like', "%$s%"))
            ->when($r->categorie, fn($q, $c) => $q->where('categorie', $c))
            ->when($r->affaire_id, fn($q, $a) => $q->where('affaire_id', $a))
            ->latest()->paginate(8)->withQueryString();
        return view('documents.index', compact('documents'));
    }

    public function create(Request $r)
    {
        return view('documents.form', ['affaires' => Affaire::visibleTo(auth()->user())->orderBy('reference')->get(), 'affaire_id' => $r->affaire_id]);
    }

    public function store(Request $r)
    {
        $d = $r->validate([
            'fichier' => 'required|file|max:20480|mimes:pdf,doc,docx,xls,xlsx,png,jpg,jpeg,txt',
            'affaire_id' => 'required|exists:affaires,id', 'categorie' => 'required|in:' . implode(',', Document::CATEGORIES),
            'nom' => 'nullable|string|max:200',
        ]);
        abort_unless(auth()->user()->canAccessAffaire(Affaire::findOrFail($d['affaire_id'])), 403);
        $file = $r->file('fichier');
        // Les fichiers sont stockés hors du dossier public : l'accès passe toujours par le contrôleur.
        $path = $file->store('documents/' . $d['affaire_id'], 'local');
        $partage = $r->boolean('partage_client') && auth()->user()->isAvocat();
        $doc = Document::create([
            'affaire_id' => $d['affaire_id'], 'user_id' => auth()->id(), 'categorie' => $d['categorie'],
            'nom' => $d['nom'] ?: $file->getClientOriginalName(), 'chemin' => $path,
            'mime' => $file->getClientMimeType(), 'taille' => $file->getSize(),
            'partage_client' => $partage, 'partage_le' => $partage ? now() : null,
        ]);
        ActivityLog::record('Document ajouté : :nom', ['nom' => $doc->nom]);
        return redirect()->route('affaires.show', $doc->affaire_id)->with('success', __('Document importé.'));
    }

    public function show(Document $document)
    {
        $this->authorizeAccess($document);
        return view('documents.show', ['document' => $document->load(['affaire.client', 'auteur'])]);
    }

    public function toggle(Document $document)
    {
        $partage = !$document->partage_client;
        $document->update(['partage_client' => $partage, 'partage_le' => $partage ? now() : null]);
        ActivityLog::record($partage ? 'Document partagé : :nom' : 'Partage retiré : :nom', ['nom' => $document->nom]);
        return back();
    }

    public function destroy(Document $document)
    {
        abort_unless(auth()->user()->canAccessAffaire($document->affaire), 403);
        Storage::disk('local')->delete($document->chemin);
        $document->delete();
        return back()->with('success', __('Document supprimé.'));
    }

    public function view(Document $document)
    {
        $this->authorizeAccess($document);
        return response()->file(Storage::disk('local')->path($document->chemin), [
            'Content-Type' => $document->mime ?: 'application/octet-stream',
            'Content-Disposition' => 'inline; filename="' . addslashes($document->nom) . '"',
        ]);
    }

    public function download(Document $document)
    {
        $this->authorizeAccess($document);
        return Storage::disk('local')->download($document->chemin, $document->nom);
    }

    /** Personnel autorisé, ou client propriétaire de l'affaire ET document explicitement partagé. */
    private function authorizeAccess(Document $d): void
    {
        $u = auth()->user();
        $ok = $u->isStaff()
            ? ($u->allows('documents.view') && $u->canAccessAffaire($d->affaire))
            : ($d->partage_client && $d->affaire->client_id === $u->effectiveClientProfile()?->id);
        abort_unless($ok && Storage::disk('local')->exists($d->chemin), 403);
    }
}
