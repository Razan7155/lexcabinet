<?php

namespace App\Http\Controllers;

use App\Models\{ActivityLog, Client, User};
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class ClientController extends Controller
{
    public function index(Request $r)
    {
        $u = auth()->user();
        $clients = Client::withCount(['affaires' => fn($q) => $q->visibleTo($u)])->with('user')
            ->when($u->isRestrictedToAssignments(), fn($q) => $q->whereHas('affaires', fn($a) => $a->visibleTo($u)))
            ->when($r->q, fn($q, $s) => $q->where(fn($w) => $w->where('nom', 'like', "%$s%")->orWhere('prenom', 'like', "%$s%")
                ->orWhere('email', 'like', "%$s%")->orWhere('telephone', 'like', "%$s%")))
            ->orderBy('nom')->paginate(8)->withQueryString();
        return view('clients.index', compact('clients'));
    }

    public function create() { abort_unless(auth()->user()->isAvocat(), 403); return view('clients.form', ['client' => new Client(['is_active' => true])]); }

    public function store(Request $r)
    {
        abort_unless(auth()->user()->isAvocat(), 403);
        $client = Client::create($this->validated($r));
        ActivityLog::record('Client ajouté : :name', ['name' => $client->nom_complet]);
        return redirect()->route('clients.show', $client)->with('success', __('Client ajouté.'));
    }

    public function show(Client $client)
    {
        abort_unless(auth()->user()->canAccessClient($client), 403);
        $client->load(['affaires' => fn($q) => $q->visibleTo(auth()->user()), 'affaires.avocat', 'user', 'contacts']);
        return view('clients.show', compact('client'));
    }

    public function edit(Client $client) { abort_unless(auth()->user()->canAccessClient($client), 403); return view('clients.form', compact('client')); }

    public function update(Request $r, Client $client)
    {
        abort_unless(auth()->user()->canAccessClient($client), 403);
        $client->update($this->validated($r, $client));
        if ($client->user) $client->user->update(['prenom' => $client->prenom, 'nom' => $client->nom, 'telephone' => $client->telephone, 'adresse' => $client->adresse, 'ville' => $client->ville]);
        return redirect()->route('clients.show', $client)->with('success', __('Fiche client mise à jour.'));
    }

    /** Désactive / réactive la fiche (et bloque l'accès portail). */
    public function toggle(Client $client)
    {
        abort_unless(auth()->user()->canAccessClient($client), 403);
        $client->update(['is_active' => !$client->is_active]);
        $client->user?->update(['is_active' => $client->is_active]);
        ActivityLog::record(($client->is_active ? 'Fiche client réactivée : :name' : 'Fiche client désactivée : :name'), ['name' => $client->nom_complet]);
        return back()->with('success', $client->is_active ? __('Fiche client réactivée.') : __('Fiche client désactivée.'));
    }

    /** Crée ou active le compte d'accès à l'espace personnel. */
    public function portal(Client $client)
    {
        abort_unless(auth()->user()->canAccessClient($client), 403);
        if (!$client->email) return back()->withErrors(['email' => __('Une adresse e-mail est nécessaire pour créer le compte.')]);
        if ($client->user) {
            $client->user->update(['is_active' => true]);
            $client->update(['is_active' => true]);
            return back()->with('success', __('Compte portail activé.'));
        }
        if (User::where('email', $client->email)->exists()) return back()->withErrors(['email' => __('Cette adresse e-mail est déjà utilisée.')]);
        $temp = Str::password(10, symbols: false) . '1a';
        $user = User::create([
            'prenom' => $client->prenom, 'nom' => $client->nom, 'email' => $client->email, 'telephone' => $client->telephone,
            'adresse' => $client->adresse, 'ville' => $client->ville, 'password' => $temp, 'role' => 'client', 'is_active' => true, 'must_change_password' => true,
        ]);
        $client->update(['user_id' => $user->id, 'is_active' => true]);
        $client->contacts()->syncWithoutDetaching([$user->id => ['role' => 'titulaire']]);
        ActivityLog::record('Compte portail créé : :name', ['name' => $client->nom_complet]);
        return back()->with('success', __('Compte portail créé.'))->with('temp_password', $temp);
    }

    private function validated(Request $r, ?Client $client = null): array
    {
        $d = $r->validate([
            'prenom' => 'required|string|max:100', 'nom' => 'required|string|max:100',
            'personne_morale' => 'nullable|boolean',
            'raison_sociale' => 'nullable|required_if:personne_morale,1|string|max:150',
            'ice' => 'nullable|string|max:30',
            'siege_social' => 'nullable|string|max:255',
            'adresse' => 'nullable|string|max:255', 'ville' => 'nullable|string|max:100',
            'telephone' => 'required|string|max:30', 'email' => 'required|email|max:150',
        ]);
        $d['personne_morale'] = $r->boolean('personne_morale');
        return $d;
    }
}
