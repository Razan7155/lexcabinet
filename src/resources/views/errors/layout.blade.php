@extends('layouts.auth')
@section('title', $title)
@section('left_title'){{ $code }}@endsection
@section('content')
<h2>{{ $title }}</h2>
<p class="s">{{ $message }}</p>
<a class="btn gold" href="{{ url('/') }}">{{ __("Retour à l'accueil") }}</a>
@endsection
