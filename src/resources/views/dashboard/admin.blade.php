@extends('layouts.app')
@section('title', __('Tableau de bord'))
@section('content')
<h1 class="page-h">{{ __('Tableau de bord') }}</h1><p class="page-sub">{{ __("Aperçu général de l'activité du cabinet") }}</p>
@php
  $stats = [['Utilisateurs totaux', $users, 'stat-users'], ['Clients enregistrés', $clients, 'stat-briefcase'], ['Affaires en cours', $enCours, 'stat-scale'], ['Affaires clôturées', $cloturees, 'stat-gavel']];
  $cols = ['nouvelle' => '#152847', 'en_cours' => '#C7A464', 'suspendue' => '#C29C52', 'cloturee' => '#684B7A'];
  $total = max(1, $counts->sum()); $acc = 0; $stops = [];
  foreach ($cols as $k => $c) { $p = ($counts[$k] ?? 0) / $total * 100; $stops[] = "$c {$acc}% " . ($acc + $p) . '%'; $acc += $p; }
@endphp
<div class="grid g4">
  @foreach ($stats as [$l, $v, $i])
    <div class="card stat"><div><div class="l">{{ __($l) }}</div><div class="v">{{ $v }}</div></div><span class="ic"><img src="{{ asset("img/$i.svg") }}" alt=""></span></div>
  @endforeach
</div>
<div class="grid g2 mt" style="gap:1.75rem">
  <div class="card"><h3>{{ __('Répartition des affaires par statut') }}</h3>
    <div class="legend">@foreach ($cols as $k => $c)<span><i style="background:{{ $c }}"></i>{{ __(\App\Models\Affaire::STATUTS[$k]) }}</span>@endforeach</div>
    <div class="donut" style="background:conic-gradient({{ implode(',', $stops) }})"></div></div>
  <div class="card"><h3>{{ __('Activités récentes du système') }}</h3>
    <div class="list-h row between"><span>{{ __('Activité') }}</span><a class="sm" style="color:var(--gold-d)" href="{{ route('activity.index') }}">{{ __('Voir tout') }}</a></div>
    @forelse ($logs as $log)
      <div class="item-row" style="padding:1.35rem 0"><span style="font-size:1.06rem;color:#1F2937">{{ $log->label }}</span><span style="color:var(--ink2)">{{ $log->created_at->format('H:i:s') }}</span></div>
    @empty <p class="muted">{{ __('Aucune activité pour le moment.') }}</p> @endforelse</div>
</div>
@endsection
