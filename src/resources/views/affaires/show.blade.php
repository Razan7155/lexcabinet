@extends('layouts.app')
@section('title', $affaire->reference)
@section('content')
@php $u = auth()->user(); $isAv = $u->isAvocat(); $canAud = $u->allows('audiences.manage'); $canDoc = $u->allows('documents.manage'); $seeDocs = $u->allows('documents.view'); @endphp
<div class="crumb"><a href="{{ route('affaires.index') }}">{{ __('Affaires') }}</a> <span style="opacity:.5">&gt;</span> <b>{{ $affaire->reference }}</b></div>
<div class="card row between" style="margin-top:1rem"><div><h2 style="font-size:1.75rem;font-weight:400">{{ $affaire->reference }} — {{ $affaire->titre }}</h2>
  <div class="muted" style="margin-top:.6rem">{{ __('Client') }} : <b style="color:#1F2937">{{ $affaire->client->nom_complet }}</b> &nbsp; {{ __('Avocat responsable') }} : <b style="color:#1F2937">{{ __('Me') }} {{ $affaire->avocat->nom_complet }}</b></div>
  @if ($affaire->description)<p class="sm" style="margin:.8rem 0 0">{{ $affaire->description }}</p>@endif</div>
  <div class="row">
    @if ($isAv)
      <form method="post" action="{{ route('affaires.statut', $affaire) }}">@csrf @method('PATCH')<select name="statut" data-autosubmit style="width:auto;border-radius:2rem;font-weight:600;background:var(--gold-btn);color:#1A1D24;border-color:var(--gold-btn)">@foreach (\App\Models\Affaire::STATUTS as $k => $v)<option value="{{ $k }}" @selected($affaire->statut === $k)>{{ __($v) }}</option>@endforeach</select></form>
    @else <x-statut :s="$affaire->statut" /> @endif</div></div>
@if ($isAv || $u->isAdmin())
<div class="card mt"><h3 style="margin-bottom:1rem">{{ __('Collaborateurs affectés') }}</h3>
  <div class="row wrap">@forelse ($affaire->assistants as $as)<span class="row" style="gap:.3rem"><span class="badge r-{{ $as->role }}">{{ $as->nom_complet }}</span>
    @if ($isAv)<form method="post" action="{{ route('affaires.assistants.remove', [$affaire, $as]) }}">@csrf @method('DELETE')<button class="ico" title="{{ __('Retirer') }}" data-confirm-title="{{ __('Retirer ce collaborateur ?') }}" data-confirm-ok="{{ __('Retirer') }}"><x-icon name="trash" :size="14" /></button></form>@endif</span>
    @empty <span class="muted sm">{{ __('Aucun assistant affecté.') }}</span>@endforelse</div>
  @if ($isAv && $assistantsDispo->isNotEmpty())<form method="post" action="{{ route('affaires.assistants.add', $affaire) }}" class="row mt">@csrf
    <select name="user_id" style="max-width:20rem">@foreach ($assistantsDispo as $as)<option value="{{ $as->id }}">{{ $as->nom_complet }}</option>@endforeach</select><button class="btn gold sm">{{ __('Affecter') }}</button></form>@endif</div>
@endif
<div class="grid g2 mt">
  <div class="card"><h3>{{ __('Publier un suivi client') }}</h3>
    @if ($isAv)
    <form method="post" action="{{ route('suivis.store', $affaire) }}">@csrf
      <div class="field"><textarea name="contenu" placeholder="{{ __('Saisissez les notes de suivi...') }}" required></textarea></div>
      <div class="row between"><label class="row sm">{{ __('Visible par le client') }} <span class="switch"><input type="checkbox" name="visible_client" value="1"><i></i></span></label><button class="btn gold">{{ __('Publier le suivi') }}</button></div>
    </form>@endif
    <div class="mt">@forelse ($affaire->suivis as $s)
      <div class="item-row"><div><b class="sm">{{ $s->created_at->translatedFormat('d M Y') }}</b> <span class="muted sm">({{ $s->visible_client ? __('visible par le client') : __('interne') }})</span><div class="sm muted">{{ $s->contenu }}</div></div>
        @if ($isAv)<div class="row" style="gap:.1rem"><form method="post" action="{{ route('suivis.toggle', $s) }}">@csrf @method('PATCH')<button class="ico" title="{{ __('Changer la visibilité') }}"><x-icon :name="$s->visible_client ? 'eye' : 'eyeoff'" /></button></form>
        <form method="post" action="{{ route('suivis.destroy', $s) }}">@csrf @method('DELETE')<button class="ico" data-confirm-title="{{ __('Supprimer ce suivi ?') }}" data-confirm-ok="{{ __('Supprimer') }}"><x-icon name="trash" /></button></form></div>@endif</div>
    @empty <p class="muted sm">{{ __('Aucun suivi.') }}</p> @endforelse</div></div>
  <div class="card"><h3>{{ __('Audiences et documents liés') }}</h3>
    <div class="row between"><b class="sm">{{ __('Audiences') }}</b>@if ($canAud)<a class="btn gold sm" href="{{ route('audiences.create', ['affaire_id' => $affaire->id]) }}">+ {{ __('Ajouter une audience') }}</a>@endif</div>
    @forelse ($affaire->audiences as $a)<div class="item-row sm"><div><b>{{ $a->date_heure->translatedFormat('d M Y - H:i') }}</b> {{ $a->type === 'echeance' ? '('.__('Échéance').')' : '' }}<div class="muted">{{ $a->lieu }}</div></div>
      <span class="muted">{{ $a->visible_client ? '✓ '.__('Visible') : __('Interne') }}</span></div>@empty <p class="muted sm">{{ __('Aucune audience.') }}</p> @endforelse
    @if ($seeDocs)
    <div class="row between mt"><b class="sm">{{ __('Documents') }}</b>@if ($canDoc)<a class="btn gold sm" href="{{ route('documents.create', ['affaire_id' => $affaire->id]) }}">+ {{ __('Importer un document') }}</a>@endif</div>
    @forelse ($affaire->documents as $d)<div class="item-row sm"><div><b>{{ $d->nom }}</b><div class="muted">{{ __('Partagé') }}, {{ $d->created_at->translatedFormat('d M Y') }}</div></div>
      <div class="row" style="gap:.1rem"><a class="ico" href="{{ route('documents.show', $d) }}"><x-icon name="eye" /></a><a class="ico blue" href="{{ route('documents.download', $d) }}"><x-icon name="download" :size="14" /></a></div></div>@empty <p class="muted sm">{{ __('Aucun document.') }}</p> @endforelse
    @endif
    @if ($u->allows('factures.view') || $u->isAdmin() || $u->isAssocie())
    <div class="row between mt"><b class="sm">{{ __('Honoraires') }}</b></div>
    @forelse ($affaire->factures as $f)<div class="item-row sm"><div><a href="{{ route('factures.show', $f) }}"><b>{{ $f->numero }}</b></a><div class="muted">{{ number_format($f->montant_ttc, 2, ',', ' ') }} {{ __('MAD') }}</div></div><span class="badge b-{{ ['brouillon'=>'nouvelle','envoyee'=>'en_cours','payee'=>'cloturee','en_retard'=>'suspendue','annulee'=>'suspendue'][$f->statut] ?? 'en_cours' }}">{{ __($f->statut_affiche) }}</span></div>
    @empty <p class="muted sm">{{ __('Aucune facture.') }}</p> @endforelse
    @endif</div>
</div>
<p class="mt"><a class="btn" href="{{ route('affaires.index') }}">{{ __('Retour') }}</a></p>
@endsection
