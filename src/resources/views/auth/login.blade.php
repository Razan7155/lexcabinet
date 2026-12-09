@extends('layouts.auth')
@section('title', __('Connexion'))
@section('left_title'){{ __('Bienvenue sur') }}<br>LexCabinet @endsection
@section('content')
<h2>{{ __('Connexion') }}</h2>
<p class="s">{{ __('Accédez à votre espace de gestion juridique') }}</p>
@if (session('status'))<div class="flash ok">{{ session('status') }}</div>@endif
<form method="post" action="{{ route('login') }}">@csrf
  <div class="fld"><input type="email" name="email" value="{{ old('email') }}" placeholder="{{ __('Adresse e-mail') }}" required autofocus></div>
  @error('email')<div class="err">{{ $message }}</div>@enderror
  <div class="fld"><input type="password" name="password" placeholder="{{ __('Mot de passe') }}" required>
    <button type="button" class="eye" data-eye aria-label="{{ __('Afficher le mot de passe') }}"><img src="{{ asset('img/eye-off.svg') }}" alt=""></button></div>
  <div class="opts"><label><input type="checkbox" name="remember" value="1"> {{ __('Se souvenir de moi') }}</label>
    <a href="{{ route('password.request') }}">{{ __('Mot de passe oublié ?') }}</a></div>
  <button class="btn gold">{{ __('Se connecter') }}</button>
</form>
<p class="foot2">{{ __("Vous n'avez pas de compte ?") }} <b>{{ __('Contactez votre administrateur') }}</b></p>
@endsection
