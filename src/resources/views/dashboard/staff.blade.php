@extends('layouts.app')
@section('title', __('Tableau de bord'))
@section('content')
<h1 class="page-h">{{ __('Tableau de bord') }}</h1><p class="page-sub">{{ __('Aperçu de vos dossiers, audiences et échéances') }}</p>
<div class="grid g4">
  <div class="card stat"><div><div class="l">{{ __('Mes clients') }}</div><div class="v">{{ $nbClients }}</div></div><span class="ic"><x-icon name="users" /></span></div>
  <div class="card stat"><div><div class="l">{{ __('Affaires en cours') }}</div><div class="v">{{ $enCours }}</div><div class="l">{{ $cloturees }} {{ __('clôturées') }}</div></div><span class="ic"><x-icon name="briefcase" /></span></div>
  <div class="card stat"><div><div class="l">{{ __('Audiences cette semaine') }}</div><div class="v">{{ $semaine }}</div></div><span class="ic"><x-icon name="calendar" /></span></div>
  <div class="card stat"><div><div class="l">{{ __('Échéances proches') }}</div><div class="v">{{ $echeances }}</div></div><span class="ic"><x-icon name="alert" /></span></div>
</div>
<div class="grid g2 mt">
  <div class="card"><h3>{{ __('Affaires récentes') }}</h3>
    @forelse ($recentes as $a)
      <div class="item-row"><div><a href="{{ auth()->user()->allows('affaires.view') ? route('affaires.show', $a) : '#' }}"><b class="sm">{{ $a->reference }} — {{ $a->titre }}</b></a><div class="muted sm">{{ __('Client') }} : {{ $a->client->nom_complet }}</div></div><x-statut :s="$a->statut" /></div>
    @empty <p class="muted">{{ __('Aucune affaire.') }}</p> @endforelse</div>
  <div class="card"><h3>{{ __('Prochaines audiences & échéances') }}</h3>
    @forelse ($prochaines as $p)
      <div class="item-row"><div><b class="sm">{{ $p->date_heure->translatedFormat('d M Y') }} — {{ $p->type === 'audience' ? __('Audience') : __('Échéance') }}</b><div class="muted sm">{{ $p->affaire->reference }}{{ $p->lieu ? ' • ' . $p->lieu : '' }}</div></div><span class="ic" style="color:var(--gold2)"><x-icon :name="$p->type === 'audience' ? 'calendar' : 'alert'" /></span></div>
    @empty <p class="muted">{{ __('Aucune audience à venir.') }}</p> @endforelse</div>
</div>
@endsection
