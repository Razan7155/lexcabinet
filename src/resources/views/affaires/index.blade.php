@extends('layouts.app')
@section('title', __('Affaires'))
@section('content')
@php $u = auth()->user(); @endphp
<h1 class="page-h">{{ __('Liste des affaires') }}</h1><p class="page-sub">{{ __('Suivez et gérez les affaires juridiques du cabinet') }}</p>
<div class="row between wrap" style="margin-bottom:16px">
  <form class="filters" style="margin:0" method="get">
    <input type="text" name="q" value="{{ request('q') }}" placeholder="{{ __('Rechercher par référence, titre ou client...') }}" style="min-width:300px">
    <select name="statut" data-autosubmit><option value="">{{ __('Tous les statuts') }}</option>@foreach (\App\Models\Affaire::STATUTS as $k => $v)<option value="{{ $k }}" @selected(request('statut') === $k)>{{ __($v) }}</option>@endforeach</select>
    @if ($u->isAvocat())<label class="sm row"><input type="checkbox" name="mine" value="1" data-autosubmit @checked(request('mine'))> {{ __('Mes affaires uniquement') }}</label>@endif
  </form>
  @if ($u->isAvocat())<a class="btn gold" href="{{ route('affaires.create') }}"><x-icon name="plus" :size="14" /> {{ __('Nouvelle affaire') }}</a>@endif
</div>
<div class="card" style="padding:12px 8px"><table><thead><tr><th>{{ __('Référence') }}</th><th>{{ __('Titre') }}</th><th>{{ __('Client') }}</th><th>{{ __('Avocat responsable') }}</th><th>{{ __("Date d'ouverture") }}</th><th>{{ __('Statut') }}</th><th></th></tr></thead><tbody>
@forelse ($affaires as $a)
<tr><td><b>{{ $a->reference }}</b></td><td>{{ $a->titre }}</td><td>{{ $a->client->nom_complet }}</td><td>{{ __('Me') }} {{ $a->avocat->nom_complet }}</td><td>{{ $a->date_ouverture->translatedFormat('d M Y') }}</td><td><x-statut :s="$a->statut" /></td>
<td class="tr-end"><a class="ico" href="{{ route('affaires.show', $a) }}" title="{{ __('Détails') }}"><x-icon name="eye" /></a>@if ($u->isAvocat())<a class="ico" href="{{ route('affaires.edit', $a) }}"><x-icon name="edit" /></a>@endif</td></tr>
@empty <tr><td colspan="7" class="muted">{{ __('Aucune affaire trouvée.') }}</td></tr> @endforelse
</tbody></table>
<div class="foot"><span>{{ __('Affichage de') }} {{ $affaires->firstItem() ?? 0 }} {{ __('à') }} {{ $affaires->lastItem() ?? 0 }} {{ __('sur') }} {{ $affaires->total() }} {{ __('affaires') }}</span><div class="pager">{{ $affaires->links('pagination.lex') }}</div></div></div>
@endsection
