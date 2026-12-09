<!DOCTYPE html>
@php $rtl = app()->getLocale() === 'ar'; $u = auth()->user(); @endphp
<html lang="{{ app()->getLocale() }}" dir="{{ $rtl ? 'rtl' : 'ltr' }}">
<head>
  <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="csrf-token" content="{{ csrf_token() }}">
  <title>@yield('title', 'LexCabinet') — LexCabinet</title>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=Cairo:wght@400;600;700&family=Cormorant+Garamond:wght@500&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body>
@php
  $nav = [['dashboard', 'home', 'Tableau de bord']];
  if ($u->isAdmin()) {
    $nav = array_merge($nav, [['users.index', 'users', 'Utilisateurs'], ['clients.index', 'users', 'Clients'], ['affaires.index', 'briefcase', 'Affaires'], ['audiences.index', 'users', 'Audiences'], ['settings.show', 'settings', 'Paramètres']]);
  } elseif ($u->isClient()) {
    $nav = array_merge($nav, [['portal.affaires', 'briefcase', 'Mes affaires'], ['portal.audiences', 'calendar', 'Mes audiences'], ['portal.documents', 'file', 'Mes documents'], ['factures.index', 'file', 'Mes factures'], ['profile.show', 'user', 'Mon profil']]);
  } else {
    // Associé, avocat, assistant juridique, stagiaire : menu selon les permissions réelles de chacun.
    if ($u->canManageUsers()) $nav[] = ['users.index', 'users', 'Utilisateurs'];
    if ($u->allows('clients.view')) $nav[] = ['clients.index', 'users', 'Clients'];
    if ($u->allows('affaires.view')) $nav[] = ['affaires.index', 'briefcase', 'Affaires'];
    if ($u->allows('audiences.view')) $nav[] = ['audiences.index', 'calendar', 'Audiences'];
    if ($u->allows('documents.view')) $nav[] = ['documents.index', 'file', 'Documents'];
    if ($u->allows('factures.view')) $nav[] = ['factures.index', 'briefcase', 'Factures'];
    if ($u->canManageUsers()) $nav[] = ['settings.show', 'settings', 'Paramètres'];
    else $nav[] = ['profile.show', 'settings', 'Paramètres'];
  }
  $base = fn($r) => explode('.', $r)[0];
  $isOn = function ($route) use ($base) {
    if ($route === 'dashboard') return request()->routeIs('dashboard');
    if ($route === 'users.index') return request()->routeIs('users.*') || request()->routeIs('activity.*');
    if ($base($route) === 'portal') return request()->routeIs($route) || request()->routeIs(preg_replace('/s$/', '', $route));
    return request()->routeIs($base($route) . '.*');
  };
@endphp
<div class="app">
  @php $icons = $u->isAdmin(); @endphp
  <aside class="side {{ $icons ? '' : 'plain' }}">
    <div>
      <div class="brand"><img src="{{ asset('img/logo-lc.svg') }}" alt="LC">LexCabinet</div>
      <nav>
        @foreach ($nav as [$route, $icon, $label])
          <a href="{{ route($route) }}" class="{{ $isOn($route) ? 'on' : '' }}">@if ($icons)<x-icon :name="$icon" :size="24" />@endif{{ __($label) }}</a>
        @endforeach
      </nav>
    </div>
    <form method="post" action="{{ route('logout') }}" class="out">@csrf
      <button class="lnk">@if ($icons)<x-icon name="logout" :size="24" />@endif{{ __('Déconnexion') }}</button>
    </form>
  </aside>
  <div class="main">
    <header class="top">
      <form class="search" action="{{ route('search') }}">@if ($icons)<x-icon name="search" :size="20" />@endif<input type="text" name="q" value="{{ request('q') }}" placeholder="{{ __('Rechercher...') }}"></form>
      <span class="sp"></span>
      <x-langswitch />
      @if ($icons)<a href="{{ route('audiences.index') }}" class="bell" title="{{ __('Audiences') }}"><x-icon name="bell" :size="24" /></a>@endif
      <a href="{{ route('profile.show') }}" class="me"><span>{{ $u->nom_complet }}</span>
        <span class="avatar">@if ($icons)<img src="{{ asset('img/avatar.svg') }}" alt="">@endif</span></a>
    </header>
    <main class="content">
      @if (session('success'))<div class="flash ok">{{ session('success') }}@if (session('temp_password')) — {{ __('Mot de passe provisoire') }} : <code>{{ session('temp_password') }}</code>@endif</div>@endif
      @if ($errors->any())<div class="flash bad">{{ $errors->first() }}</div>@endif
      @yield('content')
    </main>
  </div>
</div>
<dialog id="confirm">
  <div style="color:var(--gold2)"><x-icon name="alert" :size="30" /></div>
  <h3 data-t style="margin:10px 0 8px"></h3><p class="muted sm" data-m style="margin:0"></p>
  <div class="row"><button type="button" class="btn" data-cancel>{{ __('Annuler') }}</button><button type="button" class="btn navy" data-ok></button></div>
</dialog>
<script src="{{ asset('js/app.js') }}"></script>
</body>
</html>
