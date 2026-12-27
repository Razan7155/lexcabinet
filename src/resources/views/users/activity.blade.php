@extends('layouts.app')
@section('title', __("Journal d'activité"))
@section('content')
<div class="crumb"><a href="{{ route('users.index') }}">{{ __('Utilisateurs') }}</a> <span style="opacity:.5">&gt;</span> <b>{{ __("Journal d'activité") }}</b></div>
<div class="row between" style="margin-bottom:.5rem"><div>
<h1 class="page-h">{{ __("Journal d'activité") }}</h1><p class="page-sub">{{ __('Historique complet des actions effectuées sur la plateforme') }}</p></div>
@if ($logs->total() > 0)
<form method="post" action="{{ route('activity.clear') }}">@csrf @method('DELETE')
  <button class="btn" data-confirm-title="{{ __('Vider tout le journal ?') }}" data-confirm-text="{{ __('Toutes les entrées seront définitivement supprimées. Cette action est irréversible.') }}" data-confirm-ok="{{ __('Tout supprimer') }}"><x-icon name="trash" :size="14" /> {{ __('Tout supprimer') }}</button>
</form>
@endif
</div>
<div class="card" style="padding:0"><table><thead><tr><th>{{ __('Date') }}</th><th>{{ __('Utilisateur') }}</th><th>{{ __('Action') }}</th><th class="tr-end">{{ __('Actions') }}</th></tr></thead><tbody>
@forelse ($logs as $log)<tr><td class="sm muted">{{ $log->created_at->translatedFormat('d M Y - H:i:s') }}</td><td class="sm">{{ $log->user?->nom_complet ?? '—' }}</td><td class="sm">{{ $log->label }}</td>
<td class="tr-end"><form method="post" action="{{ route('activity.destroy', $log) }}">@csrf @method('DELETE')<button class="ico" data-confirm-title="{{ __('Supprimer cette entrée ?') }}" data-confirm-ok="{{ __('Supprimer') }}"><x-icon name="trash" /></button></form></td></tr>
@empty <tr><td colspan="4" class="muted">{{ __('Aucune activité pour le moment.') }}</td></tr>@endforelse</tbody></table>
<div class="foot" style="padding:1.25rem 1.75rem"><span>{{ $logs->total() }} {{ __('éléments') }}</span><div class="pager">{{ $logs->links('pagination.lex') }}</div></div></div>
@endsection
