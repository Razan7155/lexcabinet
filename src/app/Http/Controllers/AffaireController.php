<?php

namespace App\Http\Controllers;

use App\Models\{ActivityLog, Affaire, Client, Suivi, User};
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AffaireController extends Controller
{
    public function index(Request $r)
    {
        $affaires = Affaire::visibleTo(auth()->user())->with(['client', 'avocat'])
            ->when($r->q, fn($q, $s) => $q->where(fn($w) => $w->where('reference', 'like', "%$s%")->orWhere('titre', 'like', "%$s%")
                ->orWhereHas('client', fn($c) => $c->where('nom', 'like', "%$s%")->orWhere('prenom', 'like', "%$s%"))))
            ->when($r->statut, fn($q, $s) => $q->where('statut', $s))
            ->when($r->boolean('mine'), fn($q) => $q->where('avocat_id', auth()->id()))
            ->latest('date_ouverture')->paginate(8)->withQueryString();
        return view('affaires.index', compact('affaires'));
    }

    public function create(Request $r)
    {
        return view('affaires.form', ['affaire' => new Affaire(['statut' => 'nouvelle', 'date_ouverture' => now(), 'client_id' => $r->client_id, 'avocat_id' => auth()->id(), 'reference' => $this->nextReference()]),
            'clients' => Client::where('is_active', true)->orderBy('nom')->get(), 'avocats' => User::whereIn('role', ['avocat', 'associe'])->where('is_active', true)->get()]);
    }

    public function store(Request $r)
    {
        $affaire = Affaire::create($this->validated($r));
        ActivityLog::record('Affaire créée : :reference', ['reference' => $affaire->reference]);
        return redirect()->route('affaires.show', $affaire)->with('success', __('Affaire créée.'));
    }

    public function show(Affaire $affaire)
    {
        $u = auth()->user();
        abort_unless($u->canAccessAffaire($affaire), 403);
        $affaire->load(['client', 'avocat', 'suivis', 'audiences', 'documents', 'assistants', 'factures']);
        $assistantsDispo = $u->isAvocat()
            ? User::whereIn('role', ['assistant', 'stagiaire'])->where('is_active', true)->whereNotIn('id', $affaire->assistants->pluck('id'))->orderBy('nom')->get()
            : collect();
        return view('affaires.show', compact('affaire', 'assistantsDispo'));
    }

    public function edit(Affaire $affaire)
    {
        return view('affaires.form', ['affaire' => $affaire, 'clients' => Client::orderBy('nom')->get(), 'avocats' => User::whereIn('role', ['avocat', 'associe'])->where('is_active', true)->get()]);
    }

    public function update(Request $r, Affaire $affaire)
    {
        $affaire->update($this->validated($r, $affaire));
        return redirect()->route('affaires.show', $affaire)->with('success', __('Affaire mise à jour.'));
    }

    public function statut(Request $r, Affaire $affaire)
    {
        $r->validate(['statut' => ['required', Rule::in(array_keys(Affaire::STATUTS))]]);
        $affaire->update(['statut' => $r->statut]);
        ActivityLog::record("Statut de l'affaire :reference : :statut", ['reference' => $affaire->reference, 'statut' => __($affaire->statut_label)]);
        return back()->with('success', __('Statut mis à jour.'));
    }

    public function addAssistant(Request $r, Affaire $affaire)
    {
        $r->validate(['user_id' => ['required', Rule::exists('users', 'id')->whereIn('role', ['assistant', 'stagiaire'])->where('is_active', true)]]);
        $affaire->assistants()->syncWithoutDetaching([$r->user_id]);
        ActivityLog::record("Collaborateur affecté à l'affaire :reference", ['reference' => $affaire->reference]);
        return back()->with('success', __('Assistant affecté.'));
    }

    public function removeAssistant(Affaire $affaire, User $user)
    {
        $affaire->assistants()->detach($user->id);
        ActivityLog::record("Collaborateur retiré de l'affaire :reference", ['reference' => $affaire->reference]);
        return back()->with('success', __('Assistant retiré.'));
    }

    public function storeSuivi(Request $r, Affaire $affaire)
    {
        $d = $r->validate(['titre' => 'nullable|string|max:150', 'contenu' => 'required|string|max:5000']);
        $affaire->suivis()->create($d + ['user_id' => auth()->id(), 'visible_client' => $r->boolean('visible_client')]);
        return back()->with('success', __('Suivi enregistré.'));
    }

    public function toggleSuivi(Suivi $suivi)
    {
        $suivi->update(['visible_client' => !$suivi->visible_client]);
        return back();
    }

    public function destroySuivi(Suivi $suivi)
    {
        $suivi->delete();
        return back()->with('success', __('Suivi supprimé.'));
    }

    private function validated(Request $r, ?Affaire $a = null): array
    {
        $d = $r->validate([
            'reference' => ['nullable', 'string', 'max:50', Rule::unique('affaires')->ignore($a?->id)],
            'titre' => 'required|string|max:200', 'description' => 'nullable|string|max:5000',
            'client_id' => 'required|exists:clients,id',
            'avocat_id' => ['required', Rule::exists('users', 'id')->whereIn('role', ['avocat', 'associe'])],
            'date_ouverture' => 'required|date',
            'statut' => ['required', Rule::in(array_keys(Affaire::STATUTS))],
        ]);
        $d['reference'] = ($d['reference'] ?? null) ?: $this->nextReference();
        return $d;
    }

    private function nextReference(): string
    {
        $n = Affaire::whereYear('created_at', now()->year)->count() + 1;
        do { $ref = sprintf('AFF-%d-%03d', now()->year, $n++); } while (Affaire::where('reference', $ref)->exists());
        return $ref;
    }
}
