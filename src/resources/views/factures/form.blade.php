@extends('layouts.app')
@php $edit = $facture->exists; @endphp
@section('title', $edit ? __('Modifier la facture') : __('Nouvelle facture'))
@section('content')
<div class="crumb"><a href="{{ route('factures.index') }}">{{ __('Factures') }}</a> <span style="opacity:.5">&gt;</span> <b>{{ $edit ? $facture->numero : __('Nouvelle facture') }}</b></div>
<h1 class="page-h">{{ $edit ? __('Modifier la facture') : __('Nouvelle facture') }}</h1>
<div class="card" style="max-width:720px;margin:auto"><form method="post" action="{{ $edit ? route('factures.update', $facture) : route('factures.store') }}">@csrf @if ($edit) @method('PUT') @endif
<div class="grid g2">
  <div class="field" style="grid-column:1/-1"><label class="f">{{ __('Affaire') }}</label><select name="affaire_id" required @disabled($edit)>
    @foreach ($affaires as $a)<option value="{{ $a->id }}" @selected(old('affaire_id', $facture->affaire_id) == $a->id)>{{ $a->reference }} — {{ $a->client->nom_complet }}</option>@endforeach</select></div>
  <div class="field" style="grid-column:1/-1"><label class="f">{{ __('Libellé') }}</label><input type="text" name="libelle" value="{{ old('libelle', $facture->libelle) }}" required></div>
  <div class="field"><label class="f">{{ __('Type') }}</label><select name="type">@foreach (\App\Models\Facture::TYPES as $k => $v)<option value="{{ $k }}" @selected(old('type', $facture->type) === $k)>{{ __($v) }}</option>@endforeach</select></div>
  <div class="field"><label class="f">{{ __('Statut') }}</label><select name="statut">@foreach (\App\Models\Facture::STATUTS as $k => $v)<option value="{{ $k }}" @selected(old('statut', $facture->statut) === $k)>{{ __($v) }}</option>@endforeach</select></div>
  <div class="field"><label class="f">{{ __('Montant HT (MAD)') }}</label><input type="text" name="montant_ht" value="{{ old('montant_ht', $facture->montant_ht) }}" required></div>
  <div class="field"><label class="f">{{ __('Taux de TVA (%)') }}</label><input type="text" name="taux_tva" value="{{ old('taux_tva', $facture->taux_tva) }}" required></div>
  <div class="field"><label class="f">{{ __("Date d'émission") }}</label><input type="date" name="date_emission" value="{{ old('date_emission', optional($facture->date_emission)->format('Y-m-d')) }}" required></div>
  <div class="field"><label class="f">{{ __("Date d'échéance") }}</label><input type="date" name="date_echeance" value="{{ old('date_echeance', optional($facture->date_echeance)->format('Y-m-d')) }}"></div>
</div>
<div class="row" style="justify-content:flex-end"><a class="btn" href="{{ route('factures.index') }}">{{ __('Annuler') }}</a><button class="btn gold">{{ __('Enregistrer') }}</button></div>
</form></div>
@endsection
