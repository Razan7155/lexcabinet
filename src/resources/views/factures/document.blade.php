@php
  $rtl = app()->getLocale() === 'ar';
  $f = $facture;
  $mad = fn($v) => number_format($v, 2, ',', ' ') . ' ' . __('MAD');
  $tva = round($f->montant_ttc - (float) $f->montant_ht, 2);
  $cl = $f->client;
  $statutClass = ['payee' => 'payee', 'en_retard' => 'en_retard', 'annulee' => 'annulee'][$f->statut] ?? '';
@endphp
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ $rtl ? 'rtl' : 'ltr' }}">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>{{ __('Facture') }} {{ $f->numero }} — {{ $cabinet['nom'] }}</title>
@if ($css)<style>{!! $css !!}</style>@else<link rel="stylesheet" href="{{ asset('css/facture.css') }}">
<style>@page { size: A4; margin: 14mm; }
@media screen { html { background: #E8EBF1; } body.doc { width: 210mm; max-width: 100%; margin: 16px auto; padding: 14mm 15mm; background: #fff; box-shadow: 0 2px 12px rgba(15,35,66,.15); box-sizing: border-box; } }
@media print { body.doc { margin: 0; padding: 0; } }</style>@endif
</head>
<body class="doc {{ $rtl ? 'rtl' : '' }}">

<table class="entete"><tr>
  <td class="start" style="width:55%">
    <div class="cabinet-nom">{{ $cabinet['nom'] }}</div>
    <div class="cabinet-info">
      @if ($cabinet['adresse']){{ $cabinet['adresse'] }}<br>@endif
      @if ($cabinet['telephone']){{ __('Téléphone') }} : {{ $cabinet['telephone'] }}@endif
      @if ($cabinet['telephone'] && $cabinet['email']) &nbsp;·&nbsp; @endif
      @if ($cabinet['email']){{ $cabinet['email'] }}@endif
    </div>
  </td>
  <td class="end">
    <div class="titre">{{ __('Facture') }}</div>
    <div class="numero">{{ $f->numero }}</div>
    <div class="statut {{ $statutClass }}">{{ __($f->statut_affiche) }}</div>
  </td>
</tr></table>

<table><tr>
  <td class="bloc start" style="width:48%">
    <h4>{{ __('Émetteur') }}</h4>
    <div class="nom">{{ $cabinet['nom'] }}</div>
    @if ($cabinet['adresse']){{ $cabinet['adresse'] }}<br>@endif
    @if ($f->affaire->avocat){{ __('Avocat') }} : {{ $f->affaire->avocat->nom_complet }}@endif
  </td>
  <td class="espace"></td>
  <td class="bloc start" style="width:48%">
    <h4>{{ __('Facturé à') }}</h4>
    <div class="nom">{{ $cl->nom_complet }}</div>
    @if ($cl->personne_morale && $cl->ice)ICE : {{ $cl->ice }}<br>@endif
    @php $adr = $cl->personne_morale && $cl->siege_social ? $cl->siege_social : trim($cl->adresse . ' ' . $cl->ville); @endphp
    @if ($adr){{ $adr }}<br>@endif
    @if ($cl->email){{ $cl->email }}@endif @if ($cl->telephone) &nbsp;·&nbsp; {{ $cl->telephone }}@endif
  </td>
</tr></table>

<table class="refs"><tr>
  <td class="start"><div class="lbl">{{ __("Date d'émission") }}</div><div class="val">{{ $f->date_emission->translatedFormat('d F Y') }}</div></td>
  <td class="start"><div class="lbl">{{ __("Date d'échéance") }}</div><div class="val">{{ $f->date_echeance ? $f->date_echeance->translatedFormat('d F Y') : '—' }}</div></td>
  <td class="start"><div class="lbl">{{ __('Affaire') }}</div><div class="val">{{ $f->affaire->reference }}</div></td>
  <td class="start dernier"><div class="lbl">{{ __('Type') }}</div><div class="val">{{ __($f->type_label) }}</div></td>
</tr></table>

<table class="lignes">
  <thead><tr><th class="start">{{ __('Désignation') }}</th><th class="end" style="width:17%">{{ __('Montant HT') }}</th><th class="end" style="width:10%">{{ __('TVA') }}</th><th class="end" style="width:19%">{{ __('Montant TTC') }}</th></tr></thead>
  <tbody><tr>
    <td class="start"><div class="desc">{{ $f->libelle }}</div><div class="desc-sub">{{ $f->affaire->reference }} — {{ $f->affaire->titre }}</div></td>
    <td class="end">{{ $mad($f->montant_ht) }}</td>
    <td class="end">{{ rtrim(rtrim(number_format($f->taux_tva, 2, ',', ''), '0'), ',') }} %</td>
    <td class="end"><b>{{ $mad($f->montant_ttc) }}</b></td>
  </tr></tbody>
</table>

<table><tr><td style="width:54%"></td><td>
  <table class="totaux" style="width:100%">
    <tr><td class="start">{{ __('Montant HT') }}</td><td class="end">{{ $mad($f->montant_ht) }}</td></tr>
    <tr><td class="start">{{ __('Montant TVA') }}</td><td class="end">{{ $mad($tva) }}</td></tr>
    <tr class="ttc"><td class="start">{{ __('Montant total TTC') }}</td><td class="end">{{ $mad($f->montant_ttc) }}</td></tr>
    <tr class="regle"><td class="start">{{ __('Montant réglé') }}</td><td class="end">{{ $mad($f->montant_regle) }}</td></tr>
    <tr class="reste {{ $f->reste_a_payer <= 0.004 ? 'solde' : '' }}"><td class="start">{{ __('Reste à payer') }}</td><td class="end">{{ $mad($f->reste_a_payer) }}</td></tr>
  </table>
</td></tr></table>

@if ($f->encaissements->isNotEmpty())
<h3 class="section">{{ __('Historique des encaissements') }}</h3>
<table class="reglements">
  <thead><tr><th class="start">{{ __('Date de règlement') }}</th><th class="start">{{ __('Mode de paiement') }}</th><th class="start">{{ __('Référence') }}</th><th class="end">{{ __('Montant encaissé') }}</th></tr></thead>
  <tbody>@foreach ($f->encaissements as $e)
    <tr><td class="start">{{ $e->date_reglement->translatedFormat('d F Y') }}</td><td class="start">{{ $e->mode_paiement }}</td><td class="start">{{ $e->reference ?: '—' }}</td><td class="end">{{ $mad($e->montant) }}</td></tr>
  @endforeach</tbody>
</table>
@endif

<div class="mentions">{{ $cabinet['nom'] }}@if ($cabinet['email']) — {{ $cabinet['email'] }}@endif @if ($cabinet['telephone']) — {{ $cabinet['telephone'] }}@endif</div>
</body>
</html>
