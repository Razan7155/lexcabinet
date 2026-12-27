@extends('layouts.app')
@section('title', $affaire->reference)
@section('content')
<div class="crumb"><a href="{{ route('portal.affaires') }}">{{ __('Mes affaires') }}</a> › <b>{{ $affaire->reference }}</b></div>
<div class="card"><h2 style="font-size:19px">{{ $affaire->reference }} — {{ $affaire->titre }} <x-statut :s="$affaire->statut" /></h2>
  <div class="muted sm" style="margin-top:6px">{{ __('Avocat') }} : <b>{{ __('Me') }} {{ $affaire->avocat->nom_complet }}</b> &nbsp; {{ __("Date d'ouverture") }} : <b>{{ $affaire->date_ouverture->translatedFormat('d M Y') }}</b></div></div>
<div class="grid g2 mt">
  <div class="card"><h3>{{ __("Suivi autorisé par l'avocat") }}</h3>
    <div class="timeline">@forelse ($suivis as $s)<div class="it"><b class="sm">{{ $s->created_at->translatedFormat('d M Y') }}{{ $s->titre ? ' — ' . $s->titre : '' }}</b><div class="muted sm">{{ $s->contenu }}</div></div>@empty <p class="muted sm">{{ __('Aucun suivi publié pour le moment.') }}</p>@endforelse</div></div>
  <div class="card"><h3>{{ __('Audiences et documents partagés') }}</h3>
    <b class="sm">{{ __('Prochaines audiences') }}</b>
    @forelse ($audiences as $a)<div class="item-row sm"><div><b>{{ $a->date_heure->translatedFormat('d M Y') }} — {{ $a->lieu }}</b><div class="muted">{{ $a->description }}</div></div></div>@empty <p class="muted sm">{{ __('Aucune audience communiquée.') }}</p>@endforelse
    <b class="sm" style="display:block;margin-top:16px">{{ __('Documents partagés') }}</b>
    @forelse ($documents as $d)<div class="item-row sm"><div><a href="{{ route('portal.document', $d) }}"><b>{{ $d->nom }}</b></a><div class="muted">{{ __('Partagé le') }} {{ $d->partage_le?->translatedFormat('d M Y') }}</div></div><a class="ico blue" href="{{ route('documents.download', $d) }}"><x-icon name="download" :size="14" /></a></div>@empty <p class="muted sm">{{ __('Aucun document partagé.') }}</p>@endforelse</div>
</div>
<p style="margin-top:18px"><a class="btn" href="{{ route('portal.affaires') }}">{{ __('Retour') }}</a></p>
@endsection
