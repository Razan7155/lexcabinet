@extends('layouts.app')
@section('title', __('Tableau de bord'))
@section('content')
<h1 class="page-h">{{ __('Bonjour') }}, {{ auth()->user()->nom_complet }}</h1><p class="page-sub">{{ __('Bienvenue sur votre espace personnel sécurisé LexCabinet.') }}</p>
<div class="grid g3">
  <div class="card stat"><div><div class="l">{{ __('Mes affaires actives') }}</div><div class="v">{{ $actives }}</div></div><span class="ic"><img src="{{ asset('img/stat-briefcase.svg') }}" alt=""></span></div>
  <div class="card stat"><div><div class="l">{{ __('Prochaine audience') }}</div><div class="v" style="font-size:1.6rem">{{ $prochaine ? $prochaine->date_heure->translatedFormat('d M Y') : '—' }}</div></div><span class="ic"><img src="{{ asset('img/stat-gavel.svg') }}" alt=""></span></div>
  <div class="card stat"><div><div class="l">{{ __('Documents partagés') }}</div><div class="v">{{ $nbDocs }}</div></div><span class="ic"><x-icon name="download" :size="24" /></span></div>
</div>
<div class="grid g3 mt">
  <div class="card"><h3>{{ __('Suivi récent de mes affaires') }}</h3>
    @forelse ($suivis as $s)
      <div class="item-row"><div><a href="{{ route('portal.affaire', $s->affaire) }}"><b class="sm">{{ $s->affaire->reference }} — {{ $s->affaire->titre }}</b></a> <x-statut :s="$s->affaire->statut" />
        <div class="muted sm">{{ $s->titre ?: \Illuminate\Support\Str::limit($s->contenu, 90) }}</div></div><span class="muted sm">{{ $s->created_at->diffForHumans() }}</span></div>
    @empty <p class="muted">{{ __('Aucun suivi publié pour le moment.') }}</p> @endforelse</div>
  <div class="card"><h3>{{ __('Derniers documents partagés') }}</h3>
    @forelse ($docs as $d)
      <div class="item-row"><div><a href="{{ route('portal.document', $d) }}"><b class="sm">{{ $d->nom }}</b></a><div class="muted sm">{{ strtoupper(pathinfo($d->nom, PATHINFO_EXTENSION)) }}, {{ __('partagé le') }} {{ $d->partage_le?->translatedFormat('d M Y') }}</div></div>
        <a class="ico blue" href="{{ route('documents.download', $d) }}" title="{{ __('Télécharger') }}"><x-icon name="download" :size="14" /></a></div>
    @empty <p class="muted">{{ __('Aucun document partagé.') }}</p> @endforelse</div>
  <div class="card"><h3>{{ __('Mes factures récentes') }}</h3>
    @forelse ($factures as $f)
      <div class="item-row"><div><a href="{{ route('factures.show', $f) }}"><b class="sm">{{ $f->numero }}</b></a><div class="muted sm">{{ number_format($f->montant_ttc, 2, ',', ' ') }} {{ __('MAD') }}</div></div><span class="badge b-{{ ['brouillon'=>'nouvelle','envoyee'=>'en_cours','payee'=>'cloturee','en_retard'=>'suspendue','annulee'=>'suspendue'][$f->statut] ?? 'en_cours' }}">{{ __($f->statut_affiche) }}</span></div>
    @empty <p class="muted">{{ __('Aucune facture.') }}</p> @endforelse</div>
</div>
@endsection
