@extends('layouts.app')
@section('title', __("Détails de l'utilisateur"))
@php
  $roles = \App\Http\Controllers\UserController::ROLES;
  $perms = [
    'admin' => ['Gestion des comptes utilisateurs', 'Attribution des rôles', 'Paramètres généraux de l\'application', 'Consultation des informations générales du cabinet', 'Gestion des accès'],
    'associe' => ['Toutes les permissions de l\'avocat', 'Gestion des comptes utilisateurs et des rôles', 'Paramètres généraux de l\'application', 'Gestion des accès'],
    'avocat' => ['Gestion des fiches clients', 'Création et modification des affaires', 'Gestion des audiences et échéances', 'Gestion et partage des documents', 'Publication des informations de suivi'],
    'assistant' => collect($user->permissions ?? [])->map(fn($p) => \App\Models\User::PERMISSIONS[$p] ?? $p)->all(),
    'stagiaire' => ['Consultation des clients et affaires qui lui sont affectés', 'Consultation des audiences, échéances et documents liés', 'Aucun droit de modification'],
    'secretariat' => ['Gestion du calendrier des audiences et échéances', "Prise de rendez-vous pour l'ensemble du cabinet", 'Aucun accès aux dossiers, clients ou documents'],
    'comptable' => ['Gestion des honoraires et de la facturation', 'Consultation de toutes les factures du cabinet', 'Aucun accès aux dossiers, clients ou documents juridiques'],
    'client' => ['Consultation de ses propres affaires', 'Consultation des informations de suivi autorisées', 'Consultation des audiences et échéances communiquées', 'Consultation et téléchargement des documents partagés', 'Modification de ses informations de profil'],
  ][$user->role];
@endphp
@section('content')
<div class="crumb"><a href="{{ route('users.index') }}">{{ __('Utilisateurs') }}</a> › <b>{{ __("Détails de l'utilisateur") }}</b></div>
<h1 class="page-h">{{ __("Détails de l'utilisateur") }}</h1><p class="page-sub">{{ __('Consultez les informations et les permissions associées à ce membre du cabinet.') }}</p>
<div class="card row between"><div class="row"><span class="avatar lg">{{ mb_substr($user->prenom, 0, 1) }}{{ mb_substr($user->nom, 0, 1) }}</span>
  <div><h2 style="font-size:20px">{{ $user->nom_complet }}</h2><span class="badge r-{{ $user->role }}">{{ __($roles[$user->role]) }}</span> <span class="badge pill {{ $user->is_active ? '' : 'off' }}">{{ $user->is_active ? __('Actif') : __('Inactif') }}</span></div></div>
  <a class="btn gold" href="{{ route('users.edit', $user) }}">{{ __('Modifier le profil') }}</a></div>
<div class="grid g2 mt">
  <div class="card"><h3>{{ __('Informations personnelles') }}</h3>
    <div class="kv"><span>{{ __('E-mail') }} :</span><b>{{ $user->email }}</b></div>
    <div class="kv"><span>{{ __('Téléphone') }} :</span><b>{{ $user->telephone ?: '—' }}</b></div>
    <div class="kv"><span>{{ __('Date de création') }} :</span><b>{{ $user->created_at->translatedFormat('d M Y') }}</b></div>
    <div class="kv"><span>{{ __('Dernière connexion') }} :</span><b>{{ $user->last_login_at?->diffForHumans() ?? '—' }}</b></div></div>
  <div class="card"><h3>{{ __('Rôle et permissions attribuées') }}</h3><ul class="checks">@forelse ($perms as $p)<li>{{ __($p) }}</li>@empty <li class="muted" style="list-style:none">{{ __('Aucune permission attribuée.') }}</li>@endforelse</ul>
    @if ($user->isRestrictedToAssignments())<h3 style="margin-top:18px">{{ __('Affaires affectées') }}</h3>
      @forelse ($user->assignedAffaires as $af)<div class="item-row sm"><a href="{{ route('affaires.show', $af) }}"><b>{{ $af->reference }}</b> — {{ $af->titre }}</a></div>@empty<p class="muted sm">{{ __('Aucune affaire affectée.') }}</p>@endforelse
    @endif</div>
</div>
<p style="text-align:center;margin-top:18px"><a class="btn" href="{{ route('users.index') }}">{{ __('Retour') }}</a></p>
@endsection
