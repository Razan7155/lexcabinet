@extends('layouts.app')
@section('title', __('Mon profil'))
@section('content')
@php $labels = \App\Http\Controllers\UserController::ROLES; @endphp
<div class="crumb">{{ __('Mon profil') }}</div>
<h1 class="page-h">{{ __('Mon profil') }}</h1><p class="page-sub">{{ __('Consultez vos informations personnelles et vos paramètres de compte') }}</p>
<div class="card row between"><div class="row"><span class="avatar lg">{{ mb_substr($user->prenom, 0, 1) }}{{ mb_substr($user->nom, 0, 1) }}</span><h2 style="font-size:20px">{{ $user->nom_complet }}</h2><span class="badge r-{{ $user->role }}">{{ __($labels[$user->role]) }}</span></div>
  <a class="btn gold" href="{{ route('profile.edit') }}">{{ __('Modifier mes informations') }}</a></div>
<div class="grid g2 mt">
  <div class="card"><h3>{{ __('Informations personnelles') }}</h3>
    <div class="kv"><span>{{ __('Nom complet') }} :</span><b>{{ $user->nom_complet }}</b></div><div class="kv"><span>{{ __('Adresse e-mail') }} :</span><b>{{ $user->email }}</b></div>
    <div class="kv"><span>{{ __('Téléphone') }} :</span><b>{{ $user->telephone ?: '—' }}</b></div><div class="kv"><span>{{ __('Adresse') }} :</span><b>{{ trim($user->adresse . ', ' . $user->ville, ', ') ?: '—' }}</b></div></div>
  <div class="card"><h3>{{ __('Sécurité et préférences') }}</h3>
    <div class="kv"><span>{{ __('Mot de passe') }} :</span><span>•••••••••••• <a href="{{ route('profile.edit') }}" style="color:var(--gold2)">{{ __('Changer le mot de passe') }}</a></span></div>
    <div class="kv"><span>{{ __('Langue préférée') }} :</span><b>{{ ['fr' => 'Français', 'ar' => 'العربية', 'en' => 'English'][$user->locale] }}</b></div></div>
</div>
@endsection
