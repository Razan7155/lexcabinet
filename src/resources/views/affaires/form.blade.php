@extends('layouts.app')
@php $edit = $affaire->exists; @endphp
@section('title', $edit ? __("Modifier l'affaire") : __('Nouvelle affaire'))
@section('content')
<div class="crumb"><a href="{{ route('affaires.index') }}">{{ __('Affaires') }}</a> › <b>{{ $edit ? $affaire->reference : __('Nouvelle affaire') }}</b></div>
<h1 class="page-h">{{ $edit ? __("Modifier l'affaire") : __('Nouvelle affaire') }}</h1><p class="page-sub">{{ __("Renseignez les informations de l'affaire et désignez l'avocat responsable.") }}</p>
<div class="card" style="max-width:760px;margin:auto"><form method="post" action="{{ $edit ? route('affaires.update', $affaire) : route('affaires.store') }}">@csrf @if ($edit) @method('PUT') @endif
<div class="grid g2">
  <div class="field"><label class="f">{{ __('Numéro de référence') }}</label><input type="text" name="reference" value="{{ old('reference', $affaire->reference) }}">@error('reference')<div class="err">{{ $message }}</div>@enderror</div>
  <div class="field"><label class="f">{{ __("Date d'ouverture") }}</label><input type="date" name="date_ouverture" value="{{ old('date_ouverture', $affaire->date_ouverture?->format('Y-m-d')) }}" required></div>
  <div class="field" style="grid-column:1/-1"><label class="f">{{ __('Titre') }}</label><input type="text" name="titre" value="{{ old('titre', $affaire->titre) }}" required>@error('titre')<div class="err">{{ $message }}</div>@enderror</div>
  <div class="field" style="grid-column:1/-1"><label class="f">{{ __('Description') }}</label><textarea name="description">{{ old('description', $affaire->description) }}</textarea></div>
  <div class="field"><label class="f">{{ __('Client') }}</label><select name="client_id" required><option value="">—</option>@foreach ($clients as $c)<option value="{{ $c->id }}" @selected(old('client_id', $affaire->client_id) == $c->id)>{{ $c->nom_complet }}</option>@endforeach</select></div>
  <div class="field"><label class="f">{{ __('Avocat responsable') }}</label><select name="avocat_id" required>@foreach ($avocats as $a)<option value="{{ $a->id }}" @selected(old('avocat_id', $affaire->avocat_id) == $a->id)>{{ __('Me') }} {{ $a->nom_complet }}</option>@endforeach</select></div>
  <div class="field"><label class="f">{{ __('Statut') }}</label><select name="statut">@foreach (\App\Models\Affaire::STATUTS as $k => $v)<option value="{{ $k }}" @selected(old('statut', $affaire->statut) === $k)>{{ __($v) }}</option>@endforeach</select></div>
</div>
<div class="row" style="justify-content:flex-end"><a class="btn" href="{{ $edit ? route('affaires.show', $affaire) : route('affaires.index') }}">{{ __('Annuler') }}</a><button class="btn gold">{{ __('Enregistrer') }}</button></div>
</form></div>
@endsection
