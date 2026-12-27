@extends('layouts.app')
@section('title', __('Paramètres'))
@section('content')
<h1 class="page-h">{{ __('Paramètres généraux') }}</h1><p class="page-sub">{{ __("Informations du cabinet et réglages de l'application") }}</p>
<div class="card" style="max-width:720px"><form method="post" action="{{ route('settings.update') }}">@csrf @method('PUT')
<div class="grid g2">
  <div class="field" style="grid-column:1/-1"><label class="f">{{ __('Nom du cabinet') }}</label><input type="text" name="cabinet_nom" value="{{ old('cabinet_nom', $s['cabinet_nom'] ?? 'LexCabinet') }}" required></div>
  <div class="field"><label class="f">{{ __('E-mail du cabinet') }}</label><input type="email" name="cabinet_email" value="{{ old('cabinet_email', $s['cabinet_email']) }}"></div>
  <div class="field"><label class="f">{{ __('Téléphone') }}</label><input type="tel" name="cabinet_telephone" value="{{ old('cabinet_telephone', $s['cabinet_telephone']) }}"></div>
  <div class="field" style="grid-column:1/-1"><label class="f">{{ __('Adresse') }}</label><input type="text" name="cabinet_adresse" value="{{ old('cabinet_adresse', $s['cabinet_adresse']) }}"></div>
  <div class="field"><label class="f">{{ __('Langue par défaut') }}</label><select name="langue_defaut">@foreach (['fr' => 'Français', 'ar' => 'العربية', 'en' => 'English'] as $k => $v)<option value="{{ $k }}" @selected(old('langue_defaut', $s['langue_defaut'] ?? 'fr') === $k)>{{ $v }}</option>@endforeach</select></div>
</div>
<div class="row" style="justify-content:flex-end"><button class="btn gold">{{ __('Enregistrer') }}</button></div></form></div>
@endsection
