@extends('layouts.app')
@section('title', $client->nom_complet)
@section('content')
@php $u = auth()->user(); @endphp
<div class="crumb"><a href="{{ route('clients.index') }}">{{ __('Clients') }}</a> › <b>{{ $client->nom_complet }}</b></div>
<div class="card row between"><div class="row"><span class="avatar lg">{{ mb_substr($client->prenom, 0, 1) }}{{ mb_substr($client->nom, 0, 1) }}</span>
  <div><h2 style="font-size:20px">{{ $client->nom_complet }}</h2><span class="badge pill {{ $client->is_active ? '' : 'off' }}">{{ $client->is_active ? __('Actif') : __('Inactif') }}</span>
  <span class="badge pill {{ $client->user?->is_active ? '' : 'off' }}">{{ __('Compte portail') }} : {{ $client->user?->is_active ? __('Actif') : __('Non activé') }}</span></div></div>
  <div class="row">@if ($u->allows('clients.edit'))<a class="btn gold" href="{{ route('clients.edit', $client) }}">{{ __('Modifier') }}</a>
    @unless ($client->user?->is_active)<form method="post" action="{{ route('clients.portal', $client) }}">@csrf<button class="btn">{{ __('Activer le compte portail') }}</button></form>@endunless @endif
    @if ($u->isAvocat())<a class="btn" href="{{ route('affaires.create', ['client_id' => $client->id]) }}">{{ __('Nouvelle affaire') }}</a>@endif</div></div>
<div class="grid g2 mt">
  <div class="card"><h3>{{ __('Informations personnelles') }}</h3>
    @if ($client->personne_morale)<span class="badge cat" style="margin-bottom:.8rem;display:inline-block">{{ __('Personne morale') }}</span>
    <div class="kv"><span>{{ __('ICE') }} :</span><b>{{ $client->ice ?: '—' }}</b></div>
    <div class="kv"><span>{{ __('Siège social') }} :</span><b>{{ $client->siege_social ?: '—' }}</b></div>@endif
    <div class="kv"><span>{{ __('Nom complet') }} :</span><b>{{ $client->nom_complet }}</b></div><div class="kv"><span>{{ __('E-mail') }} :</span><b>{{ $client->email }}</b></div>
    <div class="kv"><span>{{ __('Téléphone') }} :</span><b>{{ $client->telephone }}</b></div><div class="kv"><span>{{ __('Adresse') }} :</span><b>{{ trim($client->adresse . ', ' . $client->ville, ', ') ?: '—' }}</b></div></div>
  <div class="card"><h3>{{ __('Affaires associées') }}</h3>
    @forelse ($client->affaires as $a)
      <div class="item-row"><div>@if ($u->allows('affaires.view'))<a href="{{ route('affaires.show', $a) }}"><b class="sm">{{ $a->reference }} — {{ $a->titre }}</b></a>@else<b class="sm">{{ $a->reference }} — {{ $a->titre }}</b>@endif<div class="muted sm">{{ __('Avocat') }} : {{ $a->avocat->nom_complet }}</div></div><x-statut :s="$a->statut" /></div>
    @empty <p class="muted">{{ __('Aucune affaire.') }}</p> @endforelse</div>
</div>
@if ($client->personne_morale && $u->isAvocat())
<div class="card mt"><h3>{{ __('Mandataires & contacts autorisés sur l’espace client') }}</h3>
  <p class="muted sm" style="margin-top:-.5rem">{{ __("Plusieurs représentants d'une même entreprise peuvent accéder aux dossiers communs selon leurs droits.") }}</p>
  <table style="margin-top:1rem"><thead><tr><th>{{ __('Nom & prénom') }}</th><th>{{ __('Fonction') }}</th><th>{{ __('Adresse électronique') }}</th><th>{{ __("Rôle sur l'espace client") }}</th><th>{{ __('Statut') }}</th><th class="tr-end">{{ __('Actions') }}</th></tr></thead><tbody>
  @forelse ($client->contacts as $contact)
    <tr><td><b class="sm">{{ $contact->nom_complet }}</b></td><td class="sm muted">{{ $contact->pivot->fonction ?: '—' }}</td><td class="sm">{{ $contact->email }}</td>
    <td><span class="badge {{ $contact->pivot->role === 'titulaire' ? 'b-nouvelle' : 'cat' }}">{{ $contact->pivot->role === 'titulaire' ? __('Titulaire principal (complet)') : __('Mandataire (lecture seule)') }}</span></td>
    <td><span class="dot {{ $contact->is_active ? 'act' : 'inact' }}">{{ $contact->is_active ? __('Actif') : __('Désactivé') }}</span></td>
    <td class="tr-end">@if ($contact->pivot->role === 'mandataire')<form method="post" action="{{ route('clients.contacts.toggle', [$client, $contact]) }}">@csrf @method('PATCH')
      <button class="btn sm" data-confirm-title="{{ $contact->is_active ? __('Désactiver ce mandataire ?') : __('Réactiver ce mandataire ?') }}" data-confirm-text="<b>{{ e($contact->nom_complet) }}</b>" data-confirm-ok="{{ __('Confirmer') }}">{{ $contact->is_active ? __('Désactiver') : __('Réactiver') }}</button></form>@endif</td></tr>
  @empty <tr><td colspan="6" class="muted sm">{{ __('Aucun mandataire.') }}</td></tr> @endforelse
  </tbody></table>
  <form method="post" action="{{ route('clients.contacts.store', $client) }}" class="grid g2 mt">@csrf
    <input type="text" name="prenom" placeholder="{{ __('Prénom') }}" required>
    <input type="text" name="nom" placeholder="{{ __('Nom') }}" required>
    <input type="text" name="fonction" placeholder="{{ __('Fonction') }}" style="grid-column:1/-1">
    <input type="email" name="email" placeholder="{{ __('Adresse e-mail') }}" required style="grid-column:1/-1">
    <button class="btn gold" style="grid-column:1/-1">{{ __('Ajouter un mandataire') }}</button>
  </form>
</div>
@endif
<p style="text-align:center;margin-top:18px"><a class="btn" href="{{ route('clients.index') }}">{{ __('Retour') }}</a></p>
@endsection
