<?php

namespace App\Http\Controllers;

use App\Models\{ActivityLog, Client, User};
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

/** Administration des comptes (rôle administrateur uniquement). */
class UserController extends Controller
{
    public const ROLES = ['admin' => 'Administrateur', 'associe' => 'Avocat associé', 'avocat' => 'Avocat', 'assistant' => 'Assistant juridique', 'stagiaire' => 'Stagiaire', 'secretariat' => 'Secrétariat / Accueil', 'comptable' => 'Comptable', 'client' => 'Client'];

    public function index(Request $r)
    {
        $users = User::query()
            ->when($r->q, fn($q, $s) => $q->where(fn($w) => $w->where('prenom', 'like', "%$s%")->orWhere('nom', 'like', "%$s%")->orWhere('email', 'like', "%$s%")))
            ->when($r->role, fn($q, $role) => $q->where('role', $role))
            ->orderBy('id')->paginate(8)->withQueryString();
        return view('users.index', compact('users'));
    }

    public function create() { return view('users.form', ['user' => new User(['is_active' => true, 'role' => 'avocat'])]); }

    public function store(Request $r)
    {
        $data = $this->validated($r);
        $data['password'] = $r->password;
        $data['must_change_password'] = true; // mot de passe provisoire : à changer à la première connexion
        $user = User::create($data);
        if ($user->isClient()) $this->syncClient($user);
        ActivityLog::record('Compte créé : :name (:role)', ['name' => $user->nom_complet, 'role' => __(self::ROLES[$user->role])]);
        return redirect()->route('users.index')->with('success', __('Utilisateur créé.'));
    }

    public function show(User $user) { return view('users.show', compact('user')); }

    public function edit(User $user) { return view('users.form', compact('user')); }

    public function update(Request $r, User $user)
    {
        $data = $this->validated($r, $user);
        if ($r->filled('password')) { $data['password'] = $r->password; $data['must_change_password'] = $user->id !== auth()->id(); }
        if ($user->id === auth()->id() && (!$data['is_active'] || !in_array($data['role'], ['admin', 'associe'], true))) {
            return back()->withErrors(['role' => __('Vous ne pouvez pas retirer vos propres droits d\'administrateur.')]);
        }
        $user->update($data);
        if ($user->isClient()) $this->syncClient($user);
        ActivityLog::record('Rôle utilisateur mis à jour : :role — :name', ['role' => __(self::ROLES[$user->role]), 'name' => $user->nom_complet]);
        return redirect()->route('users.show', $user)->with('success', __('Modifications enregistrées.'));
    }

    public function toggle(User $user)
    {
        abort_if($user->id === auth()->id(), 403);
        $user->update(['is_active' => !$user->is_active]);
        if ($user->isClient() && $user->clientProfile) $user->clientProfile->update(['is_active' => $user->is_active]);
        ActivityLog::record(($user->is_active ? 'Compte activé : :name' : 'Compte désactivé : :name'), ['name' => $user->nom_complet]);
        return back()->with('success', $user->is_active ? __('Compte activé.') : __('Compte désactivé.'));
    }

    private function validated(Request $r, ?User $user = null): array
    {
        $r->validate([
            'prenom' => 'required|string|max:100', 'nom' => 'required|string|max:100',
            'email' => ['required', 'email', Rule::unique('users')->ignore($user?->id)],
            'telephone' => 'nullable|string|max:30',
            'role' => 'required|in:admin,associe,avocat,assistant,stagiaire,secretariat,comptable,client',
            'password' => [$user ? 'nullable' : 'required', Password::min(8)->letters()->numbers()],
            'permissions' => 'nullable|array', 'permissions.*' => Rule::in(array_keys(User::PERMISSIONS)),
        ]);
        $data = $r->only('prenom', 'nom', 'email', 'telephone', 'role');
        $data['is_active'] = $r->boolean('is_active');
        $data['permissions'] = $r->role === 'assistant' ? array_values($r->input('permissions', [])) : null;
        return $data;
    }

    /** Un compte "client" possède toujours une fiche client liée. */
    private function syncClient(User $u): void
    {
        // Un mandataire agit pour la fiche d'un autre client : il n'a pas de fiche propre.
        if (!$u->clientProfile()->exists() && $u->mandataireClients()->exists()) return;

        Client::updateOrCreate(['user_id' => $u->id], [
            'prenom' => $u->prenom, 'nom' => $u->nom, 'email' => $u->email,
            'telephone' => $u->telephone, 'is_active' => $u->is_active,
        ]);
    }
}
