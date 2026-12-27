@extends('layouts.app')
@section('title', __('Recherche'))
@section('content')
@php $u = auth()->user(); @endphp
<h1 class="page-h">{{ __('Résultats de la recherche') }}</h1><p class="page-sub">« {{ $s }} »</p>
@if ($users->isNotEmpty())<div class="card" style="margin-bottom:16px"><h3>{{ __('Utilisateurs') }}</h3>@foreach ($users as $us)<div class="item-row"><a href="{{ route('users.show', $us) }}"><b class="sm">{{ $us->nom_complet }}</b></a><span class="badge r-{{ $us->role }}">{{ __(\App\Http\Controllers\UserController::ROLES[$us->role]) }}</span></div>@endforeach</div>@endif
@if ($clients->isNotEmpty())<div class="card" style="margin-bottom:16px"><h3>{{ __('Clients') }}</h3>@foreach ($clients as $c)<div class="item-row"><a href="{{ route('clients.show', $c) }}"><b class="sm">{{ $c->nom_complet }}</b></a><span class="muted sm">{{ $c->email }}</span></div>@endforeach</div>@endif
@if ($affaires->isNotEmpty())<div class="card" style="margin-bottom:16px"><h3>{{ __('Affaires') }}</h3>@foreach ($affaires as $a)<div class="item-row"><a href="{{ $u->isClient() ? route('portal.affaire', $a) : route('affaires.show', $a) }}"><b class="sm">{{ $a->reference }} — {{ $a->titre }}</b></a><x-statut :s="$a->statut" /></div>@endforeach</div>@endif
@if ($factures->isNotEmpty())<div class="card" style="margin-bottom:16px"><h3>{{ __('Factures') }}</h3>@foreach ($factures as $fa)<div class="item-row"><a href="{{ route('factures.show', $fa) }}"><b class="sm">{{ $fa->numero }} — {{ $fa->libelle }}</b></a><span class="muted sm">{{ $fa->client->nom_complet }}</span></div>@endforeach</div>@endif
@if ($audiences->isNotEmpty())<div class="card" style="margin-bottom:16px"><h3>{{ __('Audiences') }}</h3>@foreach ($audiences as $au)<div class="item-row"><a href="{{ $u->allows('audiences.manage') ? route('audiences.edit', $au) : route('audiences.index') }}"><b class="sm">{{ $au->type === 'audience' ? __('Audience') : __('Échéance') }} — {{ $au->affaire->reference }}</b></a><span class="muted sm">{{ $au->date_heure->translatedFormat('d M Y H:i') }}</span></div>@endforeach</div>@endif
@if ($documents->isNotEmpty())<div class="card"><h3>{{ __('Documents') }}</h3>@foreach ($documents as $d)<div class="item-row"><a href="{{ $u->isClient() ? route('portal.document', $d) : route('documents.show', $d) }}"><b class="sm">{{ $d->nom }}</b></a></div>@endforeach</div>@endif
@if ($clients->isEmpty() && $affaires->isEmpty() && $documents->isEmpty() && $users->isEmpty() && $factures->isEmpty() && $audiences->isEmpty())<div class="card muted">{{ __('Aucun résultat.') }}</div>@endif
@endsection
