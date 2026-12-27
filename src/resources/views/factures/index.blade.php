@extends('layouts.app')
@section('title', __('Factures'))
@section('content')
@php $u = auth()->user(); $manage = $u->allows('factures.manage') || $u->isAdmin() || $u->isAssocie(); @endphp
<div class="crumb"><a href="{{ route('factures.index') }}">{{ __('Factures') }}</a></div>
<div class="row between" style="margin-bottom:.4rem"><div><h1 class="page-h">{{ __('Honoraires et facturation') }}</h1><p class="page-sub">{{ __('Suivez les factures émises pour les affaires du cabinet') }}</p></div>
  @if ($manage)<div class="row"><a class="btn" href="{{ route('factures.export', request()->query()) }}">{{ __('Exporter CSV') }}</a><a class="btn gold" href="{{ route('factures.create') }}"><x-icon name="plus" :size="14" /> {{ __('Créer une facture') }}</a></div>@endif
</div>
<div class="tabs" style="margin:1.25rem 0">
  <a class="{{ !request('statut') ? 'on' : '' }}" href="{{ route('factures.index') }}">{{ __('Toutes') }} ({{ $counts->sum() }})</a>
  @foreach (\App\Models\Facture::STATUTS as $k => $v)<a class="{{ request('statut') === $k ? 'on' : '' }}" href="{{ route('factures.index', ['statut' => $k]) }}">{{ __($v) }} ({{ $counts[$k] ?? 0 }})</a>@endforeach
</div>
<div class="card" style="padding:0"><table><thead><tr><th>{{ __('N° Facture') }}</th><th>{{ __('Client') }}</th><th>{{ __('Affaire associée') }}</th><th>{{ __('Type') }}</th><th>{{ __('Montant HT') }}</th><th>{{ __('Montant TTC') }}</th><th>{{ __('Statut') }}</th><th class="tr-end">{{ __('Actions') }}</th></tr></thead><tbody>
@forelse ($factures as $f)
@php $pillClass = ['brouillon'=>'nouvelle','envoyee'=>'en_cours','payee'=>'cloturee','en_retard'=>'suspendue','annulee'=>'suspendue'][$f->statut] ?? 'en_cours'; @endphp
<tr><td><b>{{ $f->numero }}</b></td><td class="sm">{{ $f->client->nom_complet }}</td><td class="sm">{{ $f->affaire->reference }}</td><td class="sm">{{ __($f->type_label) }}</td>
<td class="sm">{{ number_format($f->montant_ht, 2, ',', ' ') }}</td><td><b>{{ number_format($f->montant_ttc, 2, ',', ' ') }}</b> {{ __('MAD') }}</td>
<td><span class="badge b-{{ $pillClass }}">{{ __($f->statut_affiche) }}</span></td>
<td class="tr-end"><div class="row" style="justify-content:flex-end;gap:.35rem">
  <a class="btn sm" href="{{ route('factures.show', $f) }}">{{ __('Détails') }}</a>
  @if ($manage && !in_array($f->statut, ['payee', 'annulee', 'brouillon']))<a class="btn sm" href="{{ route('factures.show', $f) }}#encaisser">{{ __('Encaisser') }}</a>@endif
  @if ($manage && $f->statut === 'en_retard')<form method="post" action="{{ route('factures.relancer', $f) }}">@csrf<button class="btn sm">{{ __('Relancer') }}</button></form>@endif
  @if ($manage)<a class="ico" href="{{ route('factures.edit', $f) }}"><x-icon name="edit" /></a>@endif
</div></td></tr>
@empty <tr><td colspan="8" class="muted">{{ __('Aucune facture.') }}</td></tr> @endforelse
</tbody></table>
<div class="foot" style="padding:1.25rem 1.75rem"><span>{{ __('Affichage de') }} {{ $factures->firstItem() ?? 0 }} {{ __('à') }} {{ $factures->lastItem() ?? 0 }} {{ __('sur') }} {{ $factures->total() }}</span><div class="pager">{{ $factures->links('pagination.lex') }}</div></div></div>
@endsection
