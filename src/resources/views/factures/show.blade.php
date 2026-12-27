@extends('layouts.app')
@section('title', $facture->numero)
@section('content')
@php $u = auth()->user(); $manage = $u->allows('factures.manage') || $u->isAdmin() || $u->isAssocie(); @endphp
<div class="crumb"><a href="{{ route('factures.index') }}">{{ __('Factures') }}</a> <span style="opacity:.5">&gt;</span> <b>{{ $facture->numero }}</b></div>
<div class="card row between"><div><h2 style="font-size:1.5rem;font-weight:400">{{ __('Facture') }} {{ $facture->numero }} <span class="badge b-{{ ['brouillon'=>'nouvelle','envoyee'=>'en_cours','payee'=>'cloturee','en_retard'=>'suspendue','annulee'=>'suspendue'][$facture->statut] ?? 'en_cours' }}">{{ __($facture->statut_affiche) }}</span></h2>
  <div class="muted" style="margin-top:.5rem">{{ __('Client') }} : <b>{{ $facture->client->nom_complet }}</b> &nbsp; {{ __('Affaire') }} : <b>{{ $facture->affaire->reference }}</b></div></div>
  <div class="row">
    <a class="btn" href="{{ route('factures.pdf', $facture) }}" target="_blank" rel="noopener">{{ __('Imprimer / PDF') }}</a>
    @if ($manage && !in_array($facture->statut, ['brouillon', 'annulee']))<button class="btn gold" onclick="document.getElementById('encaisser-form').style.display='block'">+ {{ __('Enregistrer un règlement') }}</button>@endif
  </div></div>
<div class="grid g2 mt" id="encaisser">
  <div class="card"><h3>{{ __('Historique des encaissements') }}</h3>
    <table><thead><tr><th>{{ __('Date de règlement') }}</th><th>{{ __('Mode de paiement') }}</th><th>{{ __('Référence') }}</th><th>{{ __('Montant encaissé') }}</th></tr></thead><tbody>
    @forelse ($facture->encaissements as $e)<tr><td class="sm">{{ $e->date_reglement->translatedFormat('d M Y') }}</td><td class="sm">{{ $e->mode_paiement }}</td><td class="sm">{{ $e->reference ?: '—' }}</td><td><b>{{ number_format($e->montant, 2, ',', ' ') }}</b> {{ __('MAD') }}</td></tr>
    @empty <tr><td colspan="4" class="muted sm">{{ __('Aucun règlement enregistré.') }}</td></tr> @endforelse</tbody></table>
    @if ($manage && !in_array($facture->statut, ['brouillon', 'annulee']))
    <form id="encaisser-form" method="post" action="{{ route('factures.encaissements.store', $facture) }}" class="grid g2 mt" style="display:none;background:var(--bg);padding:1rem;border-radius:.6rem">@csrf
      <div class="field"><label class="f">{{ __('Date de règlement') }}</label><input type="date" name="date_reglement" value="{{ now()->format('Y-m-d') }}" required></div>
      <div class="field"><label class="f">{{ __('Montant encaissé (MAD)') }}</label><input type="text" name="montant" required></div>
      <div class="field"><label class="f">{{ __('Mode de paiement') }}</label><select name="mode_paiement"><option>{{ __('Virement bancaire') }}</option><option>{{ __('Chèque') }}</option><option>{{ __('Espèces') }}</option></select></div>
      <div class="field"><label class="f">{{ __('Référence') }}</label><input type="text" name="reference"></div>
      <button class="btn gold" style="grid-column:1/-1">{{ __('Enregistrer') }}</button>
    </form>@endif
  </div>
  <div class="card"><h3>{{ __('Situation du règlement') }}</h3>
    <div class="kv"><span>{{ __('Montant total TTC') }}</span><b>{{ number_format($facture->montant_ttc, 2, ',', ' ') }} {{ __('MAD') }}</b></div>
    <div class="kv"><span style="color:var(--ok)">{{ __('Montant réglé') }}</span><b style="color:var(--ok)">{{ number_format($facture->montant_regle, 2, ',', ' ') }} {{ __('MAD') }}</b></div>
    <div class="kv"><span style="color:var(--bad)">{{ __('Reste à payer') }}</span><b style="color:var(--bad);font-size:1.25rem">{{ number_format($facture->reste_a_payer, 2, ',', ' ') }} {{ __('MAD') }}</b></div>
    @if ($manage)<div class="row mt"><label class="f sm" style="margin:0">{{ __('Statut') }}</label><form method="post" action="{{ route('factures.statut', $facture) }}">@csrf @method('PATCH')<select name="statut" data-autosubmit style="width:auto">@foreach (\App\Models\Facture::STATUTS as $k => $v)<option value="{{ $k }}" @selected($facture->statut === $k)>{{ __($v) }}</option>@endforeach</select></form></div>@endif
  </div>
</div>
<p class="mt"><a class="btn" href="{{ route('factures.index') }}">{{ __('Retour') }}</a></p>
@endsection
