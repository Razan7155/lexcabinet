@extends('layouts.auth')
@section('title', __('Mot de passe oublié'))
@section('left_title'){{ __('Réinitialisation') }}<br>{{ __('sécurisée') }}@endsection
@section('left_img', asset('img/balance-cadenas.svg'))
@section('content')
<h2>{{ __('Mot de passe oublié ?') }}</h2>
<p class="s">{{ __('Saisissez votre adresse e-mail pour recevoir un lien de réinitialisation') }}</p>
@if (session('status'))<div class="flash ok">{{ session('status') }}</div>@endif
<form method="post" action="{{ route('password.email') }}">@csrf
  <div class="fld"><input type="email" name="email" value="{{ old('email') }}" placeholder="{{ __('Adresse e-mail') }}" required autofocus></div>
  @error('email')<div class="err">{{ $message }}</div>@enderror
  <button class="btn gold">{{ __('Envoyer le lien') }}</button>
</form>
<a class="back" href="{{ route('login') }}">{{ __('Retour à la connexion') }}</a>
<p class="foot2">{{ __("Vous n'avez pas de compte ?") }} <b>{{ __('Contactez votre administrateur') }}</b></p>
@endsection
