<!DOCTYPE html>
@php $rtl = app()->getLocale() === 'ar'; @endphp
<html lang="{{ app()->getLocale() }}" dir="{{ $rtl ? 'rtl' : 'ltr' }}">
<head>
  <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
  <title>@yield('title') — LexCabinet</title>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=Cairo:wght@400;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body>
<div class="auth">
  <section class="l">
    <img class="arch" src="{{ asset('img/arche.svg') }}" alt="">
    <div class="msg">
      <img class="mono" src="{{ asset('img/monogramme.svg') }}" alt="LC">
      <h1>@yield('left_title')</h1>
      <div class="sub">{{ __('Votre espace juridique sécurisé') }}</div>
      <img class="bal" src="@yield('left_img', asset('img/balance.svg'))" alt="">
    </div>
  </section>
  <section class="r">
    <x-langswitch />
    <div class="box">@yield('content')</div>
  </section>
</div>
<script src="{{ asset('js/app.js') }}"></script>
</body>
</html>
