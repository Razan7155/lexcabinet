@extends('layouts.app')
@php $edit = $client->exists; @endphp
@section('title', $edit ? __('Modifier le client') : __('Nouveau client'))
@section('content')
<div class="crumb"><a href="{{ route('clients.index') }}">{{ __('Clients') }}</a> <span style="opacity:.5">&gt;</span> <b>{{ $edit ? __('Modifier le client') : __('Nouveau client') }}</b></div>
<h1 class="page-h">{{ $edit ? __('Modifier la fiche client') : __('Nouveau client') }}</h1><p class="page-sub">{{ __('Renseignez les coordonnées du client.') }}</p>
<div class="card" style="max-width:720px;margin:auto"><form method="post" action="{{ $edit ? route('clients.update', $client) : route('clients.store') }}">@csrf @if ($edit) @method('PUT') @endif
<div class="row" style="margin-bottom:1.25rem"><label class="row sm" style="gap:.6rem"><input type="checkbox" id="pm" name="personne_morale" value="1" @checked(old('personne_morale', $client->personne_morale))> {{ __('Client personne morale (entreprise)') }}</label></div>
<div class="grid g2">
@foreach ([['prenom', 'Prénom', 'text'], ['nom', 'Nom', 'text'], ['telephone', 'Téléphone', 'tel'], ['email', 'Adresse e-mail', 'email'], ['adresse', 'Adresse', 'text'], ['ville', 'Ville', 'text']] as [$n, $l, $t])
  <div class="field"><label class="f">{{ __($l) }}</label><input type="{{ $t }}" name="{{ $n }}" value="{{ old($n, $client->$n) }}" {{ in_array($n, ['prenom', 'nom', 'telephone', 'email']) ? 'required' : '' }}>@error($n)<div class="err">{{ $message }}</div>@enderror</div>
@endforeach
</div>
<div id="pmFields" class="grid g2" style="display:none;background:var(--bg);padding:1rem;border-radius:.6rem;margin-top:.5rem">
  <div class="field" style="grid-column:1/-1"><label class="f">{{ __('Raison sociale') }}</label><input type="text" name="raison_sociale" value="{{ old('raison_sociale', $client->raison_sociale) }}">@error('raison_sociale')<div class="err">{{ $message }}</div>@enderror</div>
  <div class="field"><label class="f">{{ __('ICE') }}</label><input type="text" name="ice" value="{{ old('ice', $client->ice) }}"></div>
  <div class="field"><label class="f">{{ __('Siège social') }}</label><input type="text" name="siege_social" value="{{ old('siege_social', $client->siege_social) }}"></div>
</div>
<div class="row" style="justify-content:flex-end;margin-top:1.25rem"><a class="btn" href="{{ $edit ? route('clients.show', $client) : route('clients.index') }}">{{ __('Annuler') }}</a><button class="btn gold">{{ __('Enregistrer') }}</button></div>
</form></div>
<script>
(function(){var c=document.getElementById('pm'),f=document.getElementById('pmFields');function t(){f.style.display=c.checked?'grid':'none';}c.addEventListener('change',t);t();})();
</script>
@endsection
