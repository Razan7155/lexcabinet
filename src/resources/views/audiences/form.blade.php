@extends('layouts.app')
@php $edit = $audience->exists; @endphp
@section('title', $edit ? __("Modifier l'audience") : __('Nouvelle audience'))
@section('content')
<div class="crumb"><a href="{{ route('audiences.index') }}">{{ __('Audiences') }}</a> › <b>{{ $edit ? __('Modifier') : __('Nouveau') }}</b></div>
<h1 class="page-h">{{ $edit ? __("Modifier l'audience ou l'échéance") : __('Nouvelle audience ou échéance') }}</h1><p class="page-sub">{{ __('Précisez la date, l\'heure, le lieu et la visibilité pour le client.') }}</p>
<div class="card" style="max-width:720px;margin:auto"><form method="post" action="{{ $edit ? route('audiences.update', $audience) : route('audiences.store') }}">@csrf @if ($edit) @method('PUT') @endif
<div class="grid g2">
  <div class="field"><label class="f">{{ __('Type') }}</label><select name="type"><option value="audience" @selected(old('type', $audience->type) === 'audience')>{{ __('Audience') }}</option><option value="echeance" @selected(old('type', $audience->type) === 'echeance')>{{ __('Échéance') }}</option></select></div>
  <div class="field"><label class="f">{{ __('Affaire associée') }}</label><select name="affaire_id" required><option value="">—</option>@foreach ($affaires as $a)<option value="{{ $a->id }}" @selected(old('affaire_id', $audience->affaire_id) == $a->id)>{{ $a->reference }} — {{ $a->titre }}</option>@endforeach</select>@error('affaire_id')<div class="err">{{ $message }}</div>@enderror</div>
  <div class="field"><label class="f">{{ __('Date') }}</label><input type="date" name="date" value="{{ old('date', $audience->date_heure?->format('Y-m-d')) }}" required></div>
  <div class="field"><label class="f">{{ __('Heure') }}</label><input type="time" name="heure" value="{{ old('heure', $audience->date_heure?->format('H:i')) }}" required></div>
  <div class="field"><label class="f">{{ __('Lieu / Tribunal') }}</label><input type="text" name="lieu" value="{{ old('lieu', $audience->lieu) }}"></div>
  <div class="field"><label class="f">{{ __('Statut') }}</label><select name="statut"><option value="confirmee" @selected(old('statut', $audience->statut) === 'confirmee')>{{ __('Confirmée') }}</option><option value="a_confirmer" @selected(old('statut', $audience->statut) === 'a_confirmer')>{{ __('À confirmer') }}</option></select></div>
  <div class="field" style="grid-column:1/-1"><label class="f">{{ __('Description') }}</label><textarea name="description">{{ old('description', $audience->description) }}</textarea></div>
</div>
<div class="row" style="margin-bottom:18px"><b class="sm">{{ __('Visible par le client') }}</b><label class="switch"><input type="checkbox" name="visible_client" value="1" @checked(old('visible_client', $audience->visible_client))><i></i></label></div>
<div class="row" style="justify-content:flex-end"><a class="btn" href="{{ route('audiences.index') }}">{{ __('Annuler') }}</a><button class="btn gold">{{ __('Enregistrer') }}</button></div>
</form></div>
@endsection
