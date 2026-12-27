@extends('layouts.app')
@section('title', __('Clients'))
@section('content')
@php $canEdit = auth()->user()->allows('clients.edit'); @endphp
<div class="crumb"><a href="{{ route('clients.index') }}">{{ __('Clients') }}</a> <span style="opacity:.5">&gt;</span> <b>{{ __('Liste des clients') }}</b></div>
<h1 class="page-h">{{ __('Liste des clients') }}</h1><p class="page-sub">{{ __("Gérez les fiches clients et leurs accès à l'espace personnel") }}</p>
<div class="row between wrap" style="margin-bottom:1.5rem">
  <form class="filters" style="margin:0" method="get"><input type="text" name="q" value="{{ request('q') }}" placeholder="{{ __('Rechercher un client par nom, téléphone ou e-mail...') }}" style="min-width:26rem"></form>
  @if (auth()->user()->isAvocat())<a class="btn gold" href="{{ route('clients.create') }}"><x-icon name="plus" :size="14" /> {{ __('Nouveau client') }}</a>@endif
</div>
<div class="card" style="padding:0"><table><thead><tr><th>{{ __('Client') }}</th><th>{{ __('Téléphone & E-mail') }}</th><th>{{ __('Affaires associées') }}</th><th>{{ __('Compte portail') }}</th><th class="tr-end">{{ __('Actions') }}</th></tr></thead><tbody>
@forelse ($clients as $c)
<tr>
  <td><div class="row"><span class="avatar sm" style="background:var(--gold-soft);color:var(--navy)">{{ mb_substr($c->prenom, 0, 1) }}{{ mb_substr($c->nom, 0, 1) }}</span><b>{{ $c->nom_complet }}</b>@unless ($c->is_active)<span class="badge pill off">{{ __('Inactif') }}</span>@endunless</div></td>
  <td class="sm">{{ $c->email }}<br><span class="muted">{{ $c->telephone }}</span></td>
  <td class="sm">{{ $c->affaires_count }} {{ trans_choice('{0} affaire|{1} affaire|[2,*] affaires', $c->affaires_count) }}</td>
  <td>@if ($c->user?->is_active)<span class="badge pill">{{ __('Activé') }}</span>
      @elseif ($canEdit)<form method="post" action="{{ route('clients.portal', $c) }}" class="row">@csrf<span class="badge pill off">{{ __('Non activé') }}</span><a href="#" onclick="this.closest('form').submit();return false" class="sm" style="color:var(--gold-d);font-weight:600">{{ __('Activer') }}</a></form>
      @else <span class="badge pill off">{{ __('Non activé') }}</span>@endif</td>
  <td class="tr-end"><div class="row" style="justify-content:flex-end;gap:.3rem">
    <a class="ico" href="{{ route('clients.show', $c) }}" title="{{ __('Fiche') }}"><x-icon name="eye" /></a>
    @if ($canEdit)<a class="ico" href="{{ route('clients.edit', $c) }}" title="{{ __('Modifier') }}"><x-icon name="edit" /></a>
    <form method="post" action="{{ route('clients.toggle', $c) }}">@csrf @method('PATCH')
      <button class="ico" data-confirm-title="{{ $c->is_active ? __('Désactiver la fiche client ?') : __('Réactiver la fiche client ?') }}" data-confirm-text="<b>{{ e($c->nom_complet) }}</b>" data-confirm-ok="{{ __('Confirmer') }}" title="{{ $c->is_active ? __('Désactiver') : __('Réactiver') }}"><x-icon :name="$c->is_active ? 'trash' : 'refresh'" /></button></form>@endif
  </div></td>
</tr>
@empty <tr><td colspan="5" class="muted">{{ __('Aucun client trouvé.') }}</td></tr> @endforelse
</tbody></table>
<div class="foot" style="padding:1.25rem 1.75rem"><span>{{ __('Affichage de') }} {{ $clients->firstItem() ?? 0 }} {{ __('à') }} {{ $clients->lastItem() ?? 0 }} {{ __('sur') }} {{ $clients->total() }} {{ __('clients') }}</span><div class="pager">{{ $clients->links('pagination.lex') }}</div></div></div>
@endsection
