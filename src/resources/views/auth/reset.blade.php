@extends('layouts.auth')
@section('title', __('Nouveau mot de passe'))
@section('left_title'){{ __('Réinitialisation') }}<br>{{ __('sécurisée') }}@endsection
@section('left_img', asset('img/balance-cadenas.svg'))
@section('content')
<h2>{{ __('Nouveau mot de passe') }}</h2>
<p class="s">{{ __("Choisissez un mot de passe d'au moins 8 caractères avec lettres et chiffres") }}</p>
<form method="post" action="{{ route('password.update') }}">@csrf
  <input type="hidden" name="token" value="{{ $token }}">
  <div class="fld"><input type="email" name="email" value="{{ old('email', $email) }}" placeholder="{{ __('Adresse e-mail') }}" required></div>
  <div class="fld"><input type="password" name="password" placeholder="{{ __('Nouveau mot de passe') }}" required></div>
  <div class="fld"><input type="password" name="password_confirmation" placeholder="{{ __('Confirmer le nouveau mot de passe') }}" required></div>
  @if ($errors->any())<div class="err">{{ $errors->first() }}</div>@endif
  <button class="btn gold">{{ __('Enregistrer') }}</button>
</form>
@endsection
