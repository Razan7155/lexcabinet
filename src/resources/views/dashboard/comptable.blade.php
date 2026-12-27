@extends('layouts.app')
@section('title', __('Tableau de bord'))
@section('content')
<h1 class="page-h">{{ __('Tableau de bord') }}</h1><p class="page-sub">{{ __("Aperçu de la facturation du cabinet") }}</p>
<div class="grid g4">
  <div class="card stat"><div><div class="l">{{ __('Factures en attente') }}</div><div class="v">{{ $enAttente }}</div></div><span class="ic"><x-icon name="file" :size="24" /></span></div>
  <div class="card stat"><div><div class="l">{{ __('Factures en retard') }}</div><div class="v">{{ $enRetard }}</div></div><span class="ic"><x-icon name="alert" :size="24" /></span></div>
  <div class="card stat"><div><div class="l">{{ __('Montant total impayé') }}</div><div class="v" style="font-size:1.6rem">{{ number_format($impaye, 0, ',', ' ') }} {{ __('MAD') }}</div></div><span class="ic"><x-icon name="briefcase" :size="24" /></span></div>
  <div class="card stat"><div><div class="l">{{ __('Encaissé ce mois-ci') }}</div><div class="v" style="font-size:1.6rem">{{ number_format($encaisseMois, 0, ',', ' ') }} {{ __('MAD') }}</div></div><span class="ic"><x-icon name="download" :size="24" /></span></div>
</div>
<div class="card mt"><h3>{{ __('Dernières factures émises') }}</h3>
  @forelse ($recentes as $f)
    @php $pillClass = ['brouillon'=>'nouvelle','envoyee'=>'en_cours','payee'=>'cloturee','en_retard'=>'suspendue','annulee'=>'suspendue'][$f->statut] ?? 'en_cours'; @endphp
    <div class="item-row"><div><a href="{{ route('factures.show', $f) }}"><b class="sm">{{ $f->numero }}</b></a><div class="muted sm">{{ $f->client->nom_complet }} — {{ $f->affaire->reference }}</div></div>
      <div class="row"><b>{{ number_format($f->montant_ttc, 2, ',', ' ') }} {{ __('MAD') }}</b><span class="badge b-{{ $pillClass }}">{{ __($f->statut_affiche) }}</span></div></div>
  @empty <p class="muted">{{ __('Aucune facture.') }}</p> @endforelse
  <p class="mt"><a class="btn gold" href="{{ route('factures.index') }}">{{ __('Voir toutes les factures') }}</a></p>
</div>
@endsection
