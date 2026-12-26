<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class ProfileController extends Controller
{
    public function show() { return view('profile.show', ['user' => auth()->user()]); }

    public function edit() { return view('profile.edit', ['user' => auth()->user()]); }

    public function update(Request $r)
    {
        $u = $r->user();
        // Le personnel (admin, avocat, assistant) peut modifier son nom ; le client garde un nom verrouillé (maquette).
        $d = $r->validate([
            'prenom' => $u->isClient() ? 'prohibited' : 'required|string|max:100',
            'nom' => $u->isClient() ? 'prohibited' : 'required|string|max:100',
            'email' => ['required', 'email', Rule::unique('users')->ignore($u->id)],
            'telephone' => 'nullable|string|max:30', 'adresse' => 'nullable|string|max:255', 'ville' => 'nullable|string|max:100',
            'locale' => 'required|in:fr,ar,en',
            'current_password' => [$u->must_change_password ? 'required' : 'nullable', 'required_with:password', 'current_password'],
            'password' => [$u->must_change_password ? 'required' : 'nullable', 'confirmed', 'different:current_password', Password::min(8)->letters()->numbers()],
        ]);
        $fields = collect($d)->only('prenom', 'nom', 'email', 'telephone', 'adresse', 'ville', 'locale')->all();
        if (!empty($d['password'])) { $fields['password'] = $d['password']; $fields['must_change_password'] = false; }
        $u->update($fields);
        $u->clientProfile?->update(collect($fields)->only('email', 'telephone', 'adresse', 'ville')->all());
        \App\Models\ActivityLog::record('Profil mis à jour : :name', ['name' => $u->nom_complet]);
        session(['locale' => $u->locale]);
        return redirect()->route('profile.show')->with('success', __('Profil mis à jour.'));
    }
}
