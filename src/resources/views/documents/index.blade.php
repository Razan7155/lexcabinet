@extends('layouts.app')
@section('title', __('Documents'))
@section('content')
@php $u = auth()->user(); $manage = $u->allows('documents.manage'); @endphp
<div class="crumb"><a href="{{ route('documents.index') }}">{{ __('Documents') }}</a> <span style="opacity:.5">&gt;</span> <b>{{ __('Gestion des documents') }}</b></div>
<h1 class="page-h">{{ __('Gestion des documents juridiques') }}</h1><p class="page-sub">{{ __('Classez les pièces par affaire et contrôlez le partage avec les clients') }}</p>
<div class="row between wrap" style="margin-bottom:1.5rem">
  <form class="filters" style="margin:0" method="get"><input type="text" name="q" value="{{ request('q') }}" placeholder="{{ __('Rechercher un document...') }}">
    <select name="categorie" data-autosubmit><option value="">{{ __('Toutes les catégories') }}</option>@foreach (\App\Models\Document::CATEGORIES as $c)<option value="{{ $c }}" @selected(request('categorie') === $c)>{{ __($c) }}</option>@endforeach</select></form>
  @if ($manage)<a class="btn gold" href="{{ route('documents.create') }}"><x-icon name="plus" :size="14" /> {{ __('Importer un document') }}</a>@endif
</div>
<div class="card" style="padding:0"><table><thead><tr><th>{{ __('Nom du fichier') }}</th><th>{{ __('Affaire') }}</th><th>{{ __('Catégorie') }}</th><th>{{ __('Partage client') }}</th><th class="tr-end">{{ __('Actions') }}</th></tr></thead><tbody>
@forelse ($documents as $d)
<tr><td><b class="sm">{{ $d->nom }}</b></td><td class="sm">{{ $d->affaire->reference }}</td><td><span class="badge cat">{{ __($d->categorie) }}</span></td>
<td>@if ($u->isAvocat())<form method="post" action="{{ route('documents.toggle', $d) }}" class="row">@csrf @method('PATCH')<label class="switch"><input type="checkbox" class="js-switch" @checked($d->partage_client)><i></i></label><span class="sm">{{ $d->partage_client ? __('Partagé') : __('Privé') }}</span></form>
  @else<span class="sm">{{ $d->partage_client ? __('Partagé') : __('Privé') }}</span>@endif</td>
<td class="tr-end"><div class="row" style="justify-content:flex-end;gap:.25rem"><a class="ico" href="{{ route('documents.show', $d) }}" title="{{ __('Consulter') }}"><x-icon name="eye" /></a><a class="ico blue" href="{{ route('documents.download', $d) }}" title="{{ __('Télécharger') }}"><x-icon name="download" :size="14" /></a>
@if ($manage)<form method="post" action="{{ route('documents.destroy', $d) }}">@csrf @method('DELETE')<button class="ico" data-confirm-title="{{ __('Supprimer ce document ?') }}" data-confirm-text="<b>{{ e($d->nom) }}</b>" data-confirm-ok="{{ __('Supprimer') }}"><x-icon name="trash" /></button></form>@endif</div></td></tr>
@empty <tr><td colspan="5" class="muted">{{ __('Aucun document.') }}</td></tr> @endforelse
</tbody></table>
<div class="foot" style="padding:1.25rem 1.75rem"><span>{{ __('Affichage de') }} {{ $documents->firstItem() ?? 0 }} {{ __('à') }} {{ $documents->lastItem() ?? 0 }} {{ __('sur') }} {{ $documents->total() }} {{ __('documents') }}</span><div class="pager">{{ $documents->links('pagination.lex') }}</div></div></div>
@endsection
