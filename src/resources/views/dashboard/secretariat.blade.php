@extends('layouts.app')
@section('title', __('Tableau de bord'))
@section('content')
<h1 class="page-h">{{ __('Tableau de bord') }}</h1><p class="page-sub">{{ __("Aperçu du calendrier des audiences et échéances") }}</p>
<div class="grid g3">
  <div class="card stat"><div><div class="l">{{ __("Audiences aujourd'hui") }}</div><div class="v">{{ $aujourdhui }}</div></div><span class="ic"><x-icon name="calendar" :size="24" /></span></div>
  <div class="card stat"><div><div class="l">{{ __('Audiences cette semaine') }}</div><div class="v">{{ $semaine }}</div></div><span class="ic"><x-icon name="calendar" :size="24" /></span></div>
  <div class="card stat"><div><div class="l">{{ __('Échéances proches') }}</div><div class="v">{{ $echeances }}</div></div><span class="ic"><x-icon name="alert" :size="24" /></span></div>
</div>
<div class="card mt"><h3>{{ __('Prochaines audiences & échéances') }}</h3>
  @forelse ($prochaines as $p)
    <div class="item-row"><div><b class="sm">{{ $p->date_heure->translatedFormat('d M Y — H:i') }}</b> — {{ $p->type === 'audience' ? __('Audience') : __('Échéance') }}<div class="muted sm">{{ $p->affaire->reference }}{{ $p->lieu ? ' • ' . $p->lieu : '' }}</div></div></div>
  @empty <p class="muted">{{ __('Aucune audience à venir.') }}</p> @endforelse
  <p class="mt"><a class="btn gold" href="{{ route('audiences.index') }}">{{ __('Ouvrir le calendrier') }}</a></p>
</div>
@endsection
