@extends('layouts.app')
@section('title', __('Mes documents'))
@section('content')
<div class="crumb"><a href="{{ route('portal.documents') }}">{{ __('Mes documents') }}</a></div>
<h1 class="page-h">{{ __('Mes documents partagés') }}</h1><p class="page-sub">{{ __('Consultez et téléchargez uniquement les documents autorisés par votre avocat.') }}</p>
<form class="filters" method="get"><input type="text" name="q" value="{{ request('q') }}" placeholder="{{ __('Rechercher un document...') }}">
  <select name="affaire_id" data-autosubmit><option value="">{{ __('Toutes les affaires') }}</option>@foreach ($affaires as $a)<option value="{{ $a->id }}" @selected(request('affaire_id') == $a->id)>{{ $a->reference }}</option>@endforeach</select>
  <select name="categorie" data-autosubmit><option value="">{{ __('Toutes les catégories') }}</option>@foreach (\App\Models\Document::CATEGORIES as $c)<option value="{{ $c }}" @selected(request('categorie') === $c)>{{ __($c) }}</option>@endforeach</select></form>
<div class="card" style="padding:12px 8px"><table><thead><tr><th>{{ __('Nom du document') }}</th><th>{{ __('Affaire associée') }}</th><th>{{ __('Catégorie') }}</th><th>{{ __('Date de partage') }}</th><th class="tr-end">{{ __('Actions') }}</th></tr></thead><tbody>
@forelse ($documents as $d)<tr><td><b class="sm">{{ $d->nom }}</b></td><td><a href="{{ route('portal.affaire', $d->affaire) }}" style="text-decoration:underline" class="sm">{{ $d->affaire->reference }}</a></td><td><span class="badge cat">{{ __($d->categorie) }}</span></td><td class="sm">{{ $d->partage_le?->translatedFormat('d M Y') }}</td>
<td class="tr-end"><div class="row" style="justify-content:flex-end;gap:4px"><a class="ico" href="{{ route('portal.document', $d) }}" title="{{ __('Consulter') }}"><x-icon name="eye" /></a><a class="ico gold" href="{{ route('documents.download', $d) }}" title="{{ __('Télécharger') }}"><x-icon name="download" :size="14" /></a></div></td></tr>
@empty <tr><td colspan="5" class="muted">{{ __('Aucun document partagé.') }}</td></tr>@endforelse</tbody></table>
<div class="foot"><span>{{ __('Affichage de') }} {{ $documents->count() ? 1 : 0 }} {{ __('à') }} {{ $documents->count() }} {{ __('sur') }} {{ $documents->count() }} {{ __('documents') }}</span></div></div>
@endsection
