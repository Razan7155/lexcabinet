@extends('layouts.app')
@php $edit = $user->exists; @endphp
@section('title', $edit ? __("Modifier l'utilisateur") : __('Ajouter un utilisateur'))
@section('content')
<div class="crumb"><a href="{{ route('users.index') }}">{{ __('Utilisateurs') }}</a> › <b>{{ $edit ? __('Modifier un utilisateur') : __('Ajouter un utilisateur') }}</b></div>
<h1 class="page-h">{{ $edit ? __("Modifier les informations de l'utilisateur") : __('Ajouter un nouvel utilisateur') }}</h1>
<p class="page-sub">{{ $edit ? __('Modifiez les informations personnelles et le statut d\'un membre du cabinet.') : __("Saisissez les informations pour créer le compte d'un nouveau membre du cabinet.") }}</p>
<div class="card" style="max-width:720px;margin:auto">
<form method="post" action="{{ $edit ? route('users.update', $user) : route('users.store') }}">@csrf @if ($edit) @method('PUT') @endif
<div class="grid g2">
  <div class="field"><label class="f">{{ __('Prénom') }}</label><input type="text" name="prenom" value="{{ old('prenom', $user->prenom) }}" required>@error('prenom')<div class="err">{{ $message }}</div>@enderror</div>
  <div class="field"><label class="f">{{ __('Téléphone') }}</label><input type="tel" name="telephone" value="{{ old('telephone', $user->telephone) }}" placeholder="+212 6 ..">@error('telephone')<div class="err">{{ $message }}</div>@enderror</div>
  <div class="field"><label class="f">{{ __('Nom') }}</label><input type="text" name="nom" value="{{ old('nom', $user->nom) }}" required>@error('nom')<div class="err">{{ $message }}</div>@enderror</div>
  <div class="field"><label class="f">{{ __('Rôle') }}</label><select name="role" id="role">
    @foreach (\App\Http\Controllers\UserController::ROLES as $k => $v)<option value="{{ $k }}" @selected(old('role', $user->role) === $k)>{{ __($v) }}</option>@endforeach</select></div>
  <div class="field"><label class="f">{{ __('Adresse e-mail') }}</label><input type="email" name="email" value="{{ old('email', $user->email) }}" required>@error('email')<div class="err">{{ $message }}</div>@enderror</div>
  <div class="field"><label class="f">{{ __('Mot de passe provisoire') }}</label><div class="pw"><input type="password" name="password" autocomplete="new-password" {{ $edit ? '' : 'required' }} placeholder="{{ $edit ? __('Laisser vide pour ne pas changer') : '' }}"><button type="button" data-eye><x-icon name="eye" :size="15" /></button></div>@error('password')<div class="err">{{ $message }}</div>@enderror</div>
</div>
<div id="perms" class="field" style="display:none;background:var(--bg);padding:14px;border-radius:8px">
  <label class="f">{{ __("Permissions de l'assistant juridique") }}</label>
  @foreach (\App\Models\User::PERMISSIONS as $k => $v)
    <label style="display:block;font-size:13px;padding:3px 0"><input type="checkbox" name="permissions[]" value="{{ $k }}" @checked(in_array($k, old('permissions', $user->permissions ?? [])))> {{ __($v) }}</label>
  @endforeach
</div>
<div class="row" style="margin:6px 0 20px"><b class="sm">{{ $edit ? __('Compte actif') : __('Activer le compte immédiatement') }}</b>
  <label class="switch"><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $user->is_active))><i></i></label></div>
<div class="row" style="justify-content:flex-end"><a class="btn" href="{{ route('users.index') }}">{{ __('Annuler') }}</a><button class="btn gold">{{ $edit ? __('Enregistrer les modifications') : __("Créer l'utilisateur") }}</button></div>
</form></div>
@endsection
