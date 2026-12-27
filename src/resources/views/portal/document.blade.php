@extends('layouts.app')
@section('title', $document->nom)
@section('content')
<div class="crumb"><a href="{{ route('portal.documents') }}">{{ __('Mes documents') }}</a> › <b>{{ $document->nom }}</b></div>
<div class="card row between"><div><h2 style="font-size:19px">{{ $document->nom }}</h2><div class="muted sm" style="margin-top:4px">{{ __('Affaire') }} : <b>{{ $document->affaire->reference }}</b> &nbsp;|&nbsp; {{ __('Catégorie') }} : <b>{{ __($document->categorie) }}</b> &nbsp;|&nbsp; {{ __('Partagé le') }} <b>{{ $document->partage_le?->translatedFormat('d M Y') }}</b></div></div>
  <a class="btn gold" href="{{ route('documents.download', $document) }}">{{ __('Télécharger le PDF') }}</a></div>
<div class="grid mt" style="grid-template-columns:2fr 1fr;align-items:start">
  <div class="viewer">@if (str_starts_with((string) $document->mime, 'image/'))<img src="{{ route('documents.view', $document) }}" alt="{{ $document->nom }}">@elseif ($document->mime === 'application/pdf')<iframe src="{{ route('documents.view', $document) }}" title="{{ $document->nom }}"></iframe>@else<p class="muted" style="padding:40px;text-align:center">{{ __("L'aperçu n'est pas disponible pour ce format. Utilisez le téléchargement.") }}</p>@endif</div>
  <div class="card"><h3>{{ __('Informations du partage') }}</h3>
    <div class="kv"><span>{{ __('Partagé par') }} :</span><b>{{ __('Me') }} {{ $document->auteur->nom_complet }}</b></div>
    <div class="kv"><span>{{ __('Date de partage') }} :</span><b>{{ $document->partage_le?->translatedFormat('d M Y') }}</b></div>
    <div class="kv"><span>{{ __('Accès') }} :</span><b>{{ __('Autorisé en lecture et téléchargement') }}</b></div></div>
</div>
<p style="margin-top:18px"><a class="btn" href="{{ route('portal.documents') }}">{{ __('Retour') }}</a></p>
@endsection
