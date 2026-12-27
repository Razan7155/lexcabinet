@extends('layouts.app')
@section('title', __('Utilisateurs'))
@section('content')
<h1 class="page-h">{{ __('Liste des utilisateurs') }}</h1><p class="page-sub">{{ __('Gérez les comptes et les rôles des membres du cabinet') }}</p>
<div class="row between wrap" style="margin-bottom:1.5rem">
  <form class="filters" style="margin:0" method="get">
    <input type="text" name="q" value="{{ request('q') }}" placeholder="{{ __('Rechercher un utilisateur...') }}">
    <select name="role" data-autosubmit><option value="">{{ __('Tous les rôles') }}</option>
      @foreach (\App\Http\Controllers\UserController::ROLES as $k => $v)<option value="{{ $k }}" @selected(request('role') === $k)>{{ __($v) }}</option>@endforeach</select>
  </form>
  <a class="btn gold" href="{{ route('users.create') }}"><x-icon name="plus" :size="14" /> {{ __('Ajouter un utilisateur') }}</a>
</div>
<div class="card" style="padding:0;overflow:hidden"><h3 style="padding:1.75rem 1.75rem 0">{{ __('Tableau') }}</h3>
<table><thead><tr><th>{{ __('Utilisateur') }}</th><th>{{ __('Rôle') }}</th><th>{{ __('Statut') }}</th><th class="tr-end">{{ __('Actions') }}</th></tr></thead><tbody>
@forelse ($users as $u)
<tr>
  <td><div class="row"><span class="avatar sm">{{ mb_substr($u->prenom, 0, 1) }}{{ mb_substr($u->nom, 0, 1) }}</span><div><b>{{ $u->nom_complet }}</b><div class="muted sm">{{ $u->email }}</div></div></div></td>
  <td><span class="badge r-{{ $u->role }}">{{ __(\App\Http\Controllers\UserController::ROLES[$u->role]) }}</span></td>
  <td><span class="dot {{ $u->is_active ? 'act' : 'inact' }}">{{ $u->is_active ? __('Actif') : __('Inactif') }}</span></td>
  <td class="tr-end"><div class="row" style="justify-content:flex-end;gap:.4rem">
    <a class="ico" href="{{ route('users.show', $u) }}" title="{{ __('Détails') }}"><x-icon name="eye" /></a>
    <a class="ico" href="{{ route('users.edit', $u) }}" title="{{ __('Modifier') }}"><x-icon name="edit" /></a>
    @if ($u->id !== auth()->id())
    <form method="post" action="{{ route('users.toggle', $u) }}">@csrf @method('PATCH')
      <label class="switch"><input type="checkbox" class="js-switch" @checked($u->is_active)
        data-confirm-title="{{ __('Désactiver le compte utilisateur ?') }}"
        data-confirm-text="{{ __('Voulez-vous vraiment désactiver l’accès de') }} <b>{{ e($u->nom_complet) }}</b> ? {{ __('L’utilisateur ne pourra plus se connecter à la plateforme.') }}"
        data-confirm-ok="{{ __('Confirmer la désactivation') }}"><i></i></label></form>
    @else<span style="width:2.6rem;display:inline-block"></span>@endif
  </div></td>
</tr>
@empty <tr><td colspan="4" class="muted">{{ __('Aucun utilisateur trouvé.') }}</td></tr> @endforelse
</tbody></table>
<div class="foot" style="padding:1.25rem 1.75rem"><span>{{ __('Affichage de') }} {{ $users->firstItem() ?? 0 }} {{ __('à') }} {{ $users->lastItem() ?? 0 }} {{ __('sur') }} {{ $users->total() }} {{ __('utilisateurs') }}</span><div class="pager">{{ $users->links('pagination.lex') }}</div></div></div>
@endsection
