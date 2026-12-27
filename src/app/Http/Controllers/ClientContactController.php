<?php

namespace App\Http\Controllers;

use App\Models\{ActivityLog, Client, User};
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/** Contacts autorisés d'un client "personne morale" : titulaire principal + mandataires (lecture seule sur le dossier). */
class ClientContactController extends Controller
{
    public function store(Request $r, Client $client)
    {
        abort_unless(auth()->user()->isAvocat(), 403);
        $d = $r->validate([
            'prenom' => 'required|string|max:100', 'nom' => 'required|string|max:100',
            'fonction' => 'nullable|string|max:150',
            'email' => 'required|email|max:150|unique:users,email',
        ]);
        $temp = Str::password(10, symbols: false) . '1a';
        $user = User::create(['prenom' => $d['prenom'], 'nom' => $d['nom'], 'email' => $d['email'], 'password' => $temp, 'role' => 'client', 'is_active' => true, 'must_change_password' => true]);
        $client->contacts()->attach($user->id, ['role' => 'mandataire', 'fonction' => $d['fonction'] ?? null]);
        ActivityLog::record('Mandataire ajouté pour le client :client : :name', ['client' => $client->nom_complet, 'name' => $user->nom_complet]);
        return back()->with('success', __('Mandataire ajouté.'))->with('temp_password', $temp);
    }

    /** Désactive ou réactive l'accès d'un mandataire, sans supprimer le lien (réversible). */
    public function toggle(Client $client, User $user)
    {
        abort_unless(auth()->user()->isAvocat(), 403);
        abort_unless($user->role === 'client' && $client->contacts()->wherePivot('role', 'mandataire')->whereKey($user->id)->exists(), 404);
        $user->update(['is_active' => !$user->is_active]);
        ActivityLog::record(($user->is_active ? 'Mandataire réactivé : :name' : 'Mandataire désactivé : :name'), ['name' => $user->nom_complet]);
        return back()->with('success', $user->is_active ? __('Mandataire réactivé.') : __('Mandataire désactivé.'));
    }
}
