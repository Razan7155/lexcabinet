@extends('layouts.app')
@section('title', __('Modifier mon profil'))
@section('content')
@php $labels = \App\Http\Controllers\UserController::ROLES; @endphp
<div class="crumb"><a href="{{ route('profile.show') }}">{{ __('Mon profil') }}</a> › <b>{{ __('Modifier mes informations') }}</b></div>
<h1 class="page-h">{{ __('Modifier mon profil') }}</h1><p class="page-sub">{{ __('Mettez à jour vos informations personnelles et vos paramètres de compte.') }}</p>
@if ($user->must_change_password)<div class="flash bad">{{ __('Vous devez définir un nouveau mot de passe avant de continuer.') }}</div>@endif
<form method="post" action="{{ route('profile.update') }}">@csrf @method('PUT')
<div class="grid g2">
  <div class="card"><h3>{{ __('Informations personnelles') }}</h3>
    @if ($user->isClient())
    <div class="field"><label class="f">{{ __('Nom complet') }}</label><input type="text" value="{{ $user->nom_complet }}" disabled></div>
    @else
    <div class="grid g2">
      <div class="field"><label class="f">{{ __('Prénom') }}</label><input type="text" name="prenom" value="{{ old('prenom', $user->prenom) }}" required>@error('prenom')<div class="err">{{ $message }}</div>@enderror</div>
      <div class="field"><label class="f">{{ __('Nom') }}</label><input type="text" name="nom" value="{{ old('nom', $user->nom) }}" required>@error('nom')<div class="err">{{ $message }}</div>@enderror</div>
    </div>
    @endif
    <div class="field"><label class="f">{{ __('Rôle') }}</label><input type="text" value="{{ __($labels[$user->role]) }}" disabled></div>
    <div class="field"><label class="f">{{ __('Adresse e-mail') }}</label><input type="email" name="email" value="{{ old('email', $user->email) }}" required>@error('email')<div class="err">{{ $message }}</div>@enderror</div>
    <div class="field"><label class="f">{{ __('Téléphone') }}</label><input type="tel" name="telephone" value="{{ old('telephone', $user->telephone) }}"></div>
    <div class="field"><label class="f">{{ __('Adresse') }}</label><input type="text" name="adresse" value="{{ old('adresse', $user->adresse) }}"></div>
    <div class="field"><label class="f">{{ __('Ville') }}</label><input type="text" name="ville" value="{{ old('ville', $user->ville) }}"></div></div>
  <div class="card"><h3>{{ __('Sécurité & Mot de passe') }}</h3>
    <div class="field"><label class="f">{{ __('Mot de passe actuel') }}</label><div class="pw"><input type="password" name="current_password" autocomplete="current-password"><button type="button" data-eye><x-icon name="eye" :size="15" /></button></div>@error('current_password')<div class="err">{{ $message }}</div>@enderror</div>
    <div class="field"><label class="f">{{ __('Nouveau mot de passe') }}</label><div class="pw"><input type="password" name="password" autocomplete="new-password"><button type="button" data-eye><x-icon name="eye" :size="15" /></button></div>@error('password')<div class="err">{{ $message }}</div>@enderror</div>
    <div class="field"><label class="f">{{ __('Confirmer le nouveau mot de passe') }}</label><input type="password" name="password_confirmation" autocomplete="new-password"></div>
    <div class="field"><label class="f">{{ __('Langue préférée') }}</label><select name="locale">@foreach (['fr' => 'Français', 'ar' => 'العربية', 'en' => 'English'] as $k => $v)<option value="{{ $k }}" @selected(old('locale', $user->locale) === $k)>{{ $v }}</option>@endforeach</select></div>
    <div class="row" style="justify-content:flex-end"><a class="btn" href="{{ route('profile.show') }}">{{ __('Annuler') }}</a><button class="btn gold">{{ __('Enregistrer') }}</button></div></div>
</div></form>
@endsection
