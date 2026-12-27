@extends('layouts.app')
@section('title', __('Mes affaires'))
@section('content')
<h1 class="page-h">{{ __('Mes affaires') }}</h1><p class="page-sub">{{ __("Consultez l'état d'avancement de vos dossiers juridiques") }}</p>
<form class="filters" method="get"><input type="text" name="q" value="{{ request('q') }}" placeholder="{{ __('Rechercher une affaire...') }}">
  <select name="statut" data-autosubmit><option value="">{{ __('Tous les statuts') }}</option>@foreach (\App\Models\Affaire::STATUTS as $k => $v)<option value="{{ $k }}" @selected(request('statut') === $k)>{{ __($v) }}</option>@endforeach</select></form>
@forelse ($affaires as $a)
<div class="card row between" style="margin-bottom:12px;padding:16px 20px"><div><b>{{ $a->reference }} — {{ $a->titre }}</b> <x-statut :s="$a->statut" />
  <div class="muted sm" style="margin-top:4px">{{ __('Avocat') }} : <b>{{ __('Me') }} {{ $a->avocat->nom_complet }}</b> &nbsp; {{ __("Date d'ouverture") }} : <b>{{ $a->date_ouverture->translatedFormat('d M Y') }}</b></div></div>
  <a class="btn" href="{{ route('portal.affaire', $a) }}">{{ __('Voir les détails') }}</a></div>
@empty <div class="card muted">{{ __('Aucune affaire à afficher.') }}</div> @endforelse
<p class="muted sm">{{ __('Affichage de') }} {{ $affaires->count() ? 1 : 0 }} {{ __('à') }} {{ $affaires->count() }} {{ __('sur') }} {{ $affaires->count() }} {{ __('affaires') }}</p>
@endsection
