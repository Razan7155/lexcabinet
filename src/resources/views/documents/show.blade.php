@extends('layouts.app')
@section('title', $document->nom)
@section('content')
@php $u = auth()->user(); @endphp
<div class="crumb"><a href="{{ route('documents.index') }}">{{ __('Documents') }}</a> › <b>{{ $document->nom }}</b></div>
<div class="card row between"><div><h2 style="font-size:19px">{{ $document->nom }}</h2><div class="muted sm" style="margin-top:4px">{{ __('Affaire') }} : <b>{{ $document->affaire->reference }}</b> &nbsp;|&nbsp; {{ __('Catégorie') }} : <b>{{ __($document->categorie) }}</b> &nbsp;|&nbsp; {{ __("Date d'ajout") }} : <b>{{ $document->created_at->translatedFormat('d M Y') }}</b></div></div>
  <a class="btn gold" href="{{ route('documents.download', $document) }}">{{ __('Télécharger le fichier') }}</a></div>
<div class="grid mt" style="grid-template-columns:2fr 1fr;align-items:start">
  <div class="viewer">@if (str_starts_with((string) $document->mime, 'image/'))<img src="{{ route('documents.view', $document) }}" alt="{{ $document->nom }}">@elseif ($document->mime === 'application/pdf')<iframe src="{{ route('documents.view', $document) }}" title="{{ $document->nom }}"></iframe>@else<p class="muted" style="padding:40px;text-align:center">{{ __("L'aperçu n'est pas disponible pour ce format. Utilisez le téléchargement.") }}</p>@endif</div>
  <div class="card"><h3>{{ __('Informations du document') }}</h3>
    <div class="kv"><span>{{ __('Ajouté par') }} :</span><b>{{ $document->auteur->nom_complet }}</b></div>
    <div class="kv"><span>{{ __('Client') }} :</span><b>{{ $document->affaire->client->nom_complet }}</b></div>
    <div class="kv"><span>{{ __('Taille') }} :</span><b>{{ number_format($document->taille / 1024, 0, ',', ' ') }} Ko</b></div>
    <div class="kv"><span>{{ __('Partage avec le client') }} :</span>
      @if ($u->isAvocat())<form method="post" action="{{ route('documents.toggle', $document) }}" class="row">@csrf @method('PATCH')<label class="switch"><input type="checkbox" class="js-switch" @checked($document->partage_client)><i></i></label></form>
      @else<b>{{ $document->partage_client ? __('Partagé') : __('Privé') }}</b>@endif</div>
    @if ($document->partage_le)<div class="kv"><span>{{ __('Date de partage') }} :</span><b>{{ $document->partage_le->translatedFormat('d M Y') }}</b></div>@endif</div>
</div>
<p style="margin-top:18px"><a class="btn" href="{{ route('documents.index') }}">{{ __('Retour aux documents') }}</a></p>
@endsection
