@props(['s'])
<span class="badge b-{{ $s }}">{{ __(\App\Models\Affaire::STATUTS[$s] ?? $s) }}</span>
