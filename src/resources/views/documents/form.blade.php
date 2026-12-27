@extends('layouts.app')
@section('title', __('Importer un document'))
@section('content')
<div class="crumb"><a href="{{ route('documents.index') }}">{{ __('Documents') }}</a> › <b>{{ __('Importer un document') }}</b></div>
<h1 class="page-h">{{ __('Importer un document juridique') }}</h1><p class="page-sub">{{ __('PDF, Word, Excel, image ou texte — 20 Mo maximum.') }}</p>
<div class="card" style="max-width:640px;margin:auto"><form method="post" action="{{ route('documents.store') }}" enctype="multipart/form-data">@csrf
  <div class="field"><label class="f">{{ __('Fichier') }}</label><input type="file" name="fichier" required>@error('fichier')<div class="err">{{ $message }}</div>@enderror</div>
  <div class="field"><label class="f">{{ __('Nom du document') }} ({{ __('facultatif') }})</label><input type="text" name="nom" value="{{ old('nom') }}"></div>
  <div class="grid g2"><div class="field"><label class="f">{{ __('Affaire associée') }}</label><select name="affaire_id" required><option value="">—</option>@foreach ($affaires as $a)<option value="{{ $a->id }}" @selected(old('affaire_id', $affaire_id) == $a->id)>{{ $a->reference }} — {{ $a->titre }}</option>@endforeach</select></div>
  <div class="field"><label class="f">{{ __('Catégorie') }}</label><select name="categorie">@foreach (\App\Models\Document::CATEGORIES as $c)<option value="{{ $c }}" @selected(old('categorie') === $c)>{{ __($c) }}</option>@endforeach</select></div></div>
  @if (auth()->user()->isAvocat())<div class="row" style="margin-bottom:18px"><b class="sm">{{ __('Partager avec le client') }}</b><label class="switch"><input type="checkbox" name="partage_client" value="1" @checked(old('partage_client'))><i></i></label></div>@endif
  <div class="row" style="justify-content:flex-end"><a class="btn" href="{{ url()->previous() }}">{{ __('Annuler') }}</a><button class="btn gold">{{ __('Importer') }}</button></div>
</form></div>
@endsection
