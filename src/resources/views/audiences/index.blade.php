@extends('layouts.app')
@section('title', __('Audiences'))
@section('content')
@php $u = auth()->user(); $manage = $u->allows('audiences.manage'); $prev = $mois->copy()->subMonth()->format('Y-m'); $next = $mois->copy()->addMonth()->format('Y-m'); @endphp
<div class="crumb"><a href="{{ route('audiences.index') }}">{{ __('Audiences') }}</a> <span style="opacity:.5">&gt;</span> <b>{{ __('Calendrier') }}</b></div>
<h1 class="page-h">{{ __('Calendrier des audiences et échéances') }}</h1><p class="page-sub">{{ __('Planifiez et suivez les dates juridiques importantes') }}</p>
<div class="row between wrap" style="margin-bottom:1.5rem">
  <div class="row">
    <div class="tabs" style="margin:0"><a class="{{ $vue === 'mois' ? 'on' : '' }}" href="{{ route('audiences.index', ['vue' => 'mois', 'm' => $mois->format('Y-m')]) }}">{{ __('Mois') }}</a><a class="{{ $vue === 'liste' ? 'on' : '' }}" href="{{ route('audiences.index', ['vue' => 'liste']) }}">{{ __('Liste') }}</a></div>
    @if ($vue === 'mois')
      <a class="ico" href="{{ route('audiences.index', ['m' => now()->format('Y-m')]) }}" title="{{ __("Aujourd'hui") }}">|‹</a><a class="ico" href="{{ route('audiences.index', ['m' => $prev]) }}">‹</a>
      <b>{{ $mois->translatedFormat('F Y') }}</b><a class="ico" href="{{ route('audiences.index', ['m' => $next]) }}">›</a>
    @endif
  </div>
  @if ($manage)<a class="btn gold" href="{{ route('audiences.create') }}">+ {{ __('Nouvelle audience') }}</a>@endif
</div>

@if ($vue === 'mois')
<div class="grid" style="grid-template-columns:2fr 1fr;align-items:start">
  <div class="card"><h3>{{ $mois->translatedFormat('F Y') }}</h3>
    <table class="cal"><thead><tr>@foreach ($weeks[0] as $d)<th>{{ $d->translatedFormat('D') }}</th>@endforeach</tr></thead><tbody>
    @foreach ($weeks as $week)<tr>@foreach ($week as $d)
      <td class="{{ $d->month !== $mois->month ? 'out' : '' }} {{ $d->isSameDay($jour) ? 'sel' : '' }}"><a class="d" href="{{ route('audiences.index', ['m' => $mois->format('Y-m'), 'd' => $d->toDateString()]) }}">{{ $d->day }}
        @foreach ($events->get($d->toDateString(), []) as $e)<span class="chip {{ $e->type === 'audience' ? 'a' : 'e' }}">{{ $e->type === 'audience' ? __('Audience') : __('Échéance') }} - {{ $e->affaire->reference }}</span>@endforeach</a></td>
    @endforeach</tr>@endforeach</tbody></table></div>
  <div class="card"><h3>{{ __('Détails du') }} {{ $jour->translatedFormat('d M Y') }}</h3>
    @forelse ($selection as $e)
      <div style="padding-bottom:1.1rem;margin-bottom:1.1rem;border-bottom:1px solid var(--line2)">
        <div class="row between"><b style="color:#111827">{{ __('Heure') }} : {{ $e->date_heure->format('H:i') }}</b>
          @if ($manage)<div class="row" style="gap:.2rem"><a class="ico" href="{{ route('audiences.edit', $e) }}"><x-icon name="edit" /></a>
            <form method="post" action="{{ route('audiences.destroy', $e) }}">@csrf @method('DELETE')<button class="ico" data-confirm-title="{{ __('Supprimer cet élément ?') }}" data-confirm-ok="{{ __('Supprimer') }}"><x-icon name="trash" /></button></form></div>@endif</div>
        <p class="sm" style="margin:.6rem 0"><b>{{ __('Affaire') }}</b> : @if ($u->allows('affaires.view'))<a href="{{ route('affaires.show', $e->affaire) }}" style="text-decoration:underline">{{ $e->affaire->reference }} ({{ $e->affaire->titre }})</a>@else{{ $e->affaire->reference }}@endif</p>
        <p class="sm" style="margin:.6rem 0"><b>{{ __('Lieu') }}</b> : {{ $e->lieu ?: '—' }}</p>
        <p class="sm" style="margin:.6rem 0"><b>{{ __('Objet') }}</b> : {{ $e->description ?: '—' }}</p>
        <div class="row between" style="margin-top:1rem"><span class="sm">{{ __('Visible par le client') }}</span>
          @if ($manage)<form method="post" action="{{ route('audiences.toggle', $e) }}">@csrf @method('PATCH')<label class="switch"><input type="checkbox" class="js-switch" @checked($e->visible_client)><i></i></label></form>
          @else<b>{{ $e->visible_client ? __('Oui') : __('Non') }}</b>@endif</div>
      </div>
    @empty <p class="muted sm">{{ __('Aucune audience ni échéance ce jour.') }}</p> @endforelse</div>
</div>
@else
<div class="tabs"><a class="{{ !$passees ? 'on' : '' }}" href="{{ route('audiences.index', ['vue' => 'liste']) }}">{{ __('À venir') }}</a><a class="{{ $passees ? 'on' : '' }}" href="{{ route('audiences.index', ['vue' => 'liste', 'periode' => 'passees']) }}">{{ __('Passées') }}</a></div>
<div class="card" style="padding:0"><table><thead><tr><th>{{ __('Date & Heure') }}</th><th>{{ __('Type') }}</th><th>{{ __('Affaire associée') }}</th><th>{{ __('Lieu / Tribunal') }}</th><th>{{ __('Objet') }}</th><th>{{ __('Client') }}</th><th></th></tr></thead><tbody>
@forelse ($items as $e)<tr><td class="sm">{{ $e->date_heure->translatedFormat('d M Y - H:i') }}</td><td>{{ $e->type === 'audience' ? __('Audience') : __('Échéance') }}</td><td><b class="sm">{{ $e->affaire->reference }}</b></td><td class="sm">{{ $e->lieu }}</td><td class="sm">{{ $e->description }}</td><td class="sm">{{ $e->visible_client ? __('Visible') : __('Interne') }}</td>
<td class="tr-end">@if ($manage)<a class="ico" href="{{ route('audiences.edit', $e) }}"><x-icon name="edit" /></a>@endif</td></tr>
@empty <tr><td colspan="7" class="muted">{{ __('Aucune audience.') }}</td></tr> @endforelse</tbody></table>
<div class="foot" style="padding:1.25rem 1.75rem"><span>{{ $items->total() }} {{ __('éléments') }}</span><div class="pager">{{ $items->links('pagination.lex') }}</div></div></div>
@endif
@endsection
