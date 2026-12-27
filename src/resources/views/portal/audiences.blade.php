@extends('layouts.app')
@section('title', __('Mes audiences'))
@section('content')
<div class="crumb"><a href="{{ route('portal.audiences') }}">{{ __('Mes audiences') }}</a></div>
<h1 class="page-h">{{ __('Mes audiences et échéances') }}</h1><p class="page-sub">{{ __('Consultez uniquement les audiences et dates communicables par le cabinet.') }}</p>
<div class="tabs"><a class="{{ !$passees ? 'on' : '' }}" href="{{ route('portal.audiences') }}">{{ __('À venir') }}</a><a class="{{ $passees ? 'on' : '' }}" href="{{ route('portal.audiences', ['periode' => 'passees']) }}">{{ __('Passées') }}</a></div>
<div class="card" style="padding:12px 8px"><table><thead><tr><th>{{ __('Date & Heure') }}</th><th>{{ __('Affaire associée') }}</th><th>{{ __('Lieu / Tribunal') }}</th><th>{{ __('Objet') }}</th><th>{{ __('Statut') }}</th></tr></thead><tbody>
@forelse ($audiences as $a)<tr><td class="sm">{{ $a->date_heure->translatedFormat('d M Y - H:i') }}</td><td><a href="{{ route('portal.affaire', $a->affaire) }}" style="text-decoration:underline" class="sm">{{ $a->affaire->reference }}</a></td><td class="sm">{{ $a->lieu }}</td><td class="sm">{{ $a->type === 'echeance' ? __('Échéance') . ' — ' : '' }}{{ $a->description }}</td>
<td><span class="badge pill">{{ $a->statut === 'confirmee' ? __('Confirmée') : __('À confirmer') }}</span></td></tr>
@empty <tr><td colspan="5" class="muted">{{ __('Aucune audience.') }}</td></tr>@endforelse</tbody></table>
<div class="foot"><span>{{ __('Affichage de') }} {{ $audiences->count() ? 1 : 0 }} {{ __('à') }} {{ $audiences->count() }} {{ __('sur') }} {{ $audiences->count() }} {{ __('audiences') }}</span></div></div>
@endsection
