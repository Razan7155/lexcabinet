<?php

namespace App\Http\Controllers;

use App\Models\{ActivityLog, Affaire, Audience};
use Carbon\Carbon;
use Illuminate\Http\Request;

class AudienceController extends Controller
{
    public function index(Request $r)
    {
        $vue = $r->query('vue', 'mois');
        $mois = Carbon::createFromFormat('Y-m', $r->query('m', now()->format('Y-m')))->startOfMonth();
        $jour = $r->filled('d') ? Carbon::parse($r->d) : (now()->isSameMonth($mois) ? now() : $mois->copy());

        if ($vue === 'liste') {
            $passees = $r->query('periode') === 'passees';
            $items = Audience::with('affaire.client')->whereIn('affaire_id', Affaire::visibleTo(auth()->user())->select('id'))
                ->when($passees, fn($q) => $q->where('date_heure', '<', now())->orderByDesc('date_heure'), fn($q) => $q->where('date_heure', '>=', now())->orderBy('date_heure'))
                ->paginate(10)->withQueryString();
            return view('audiences.index', compact('vue', 'mois', 'jour', 'items', 'passees'));
        }

        $events = Audience::with('affaire')->whereIn('affaire_id', Affaire::visibleTo(auth()->user())->select('id'))->whereBetween('date_heure', [$mois->copy()->startOfMonth()->startOfWeek(), $mois->copy()->endOfMonth()->endOfWeek()])
            ->orderBy('date_heure')->get()->groupBy(fn($a) => $a->date_heure->toDateString());
        $weeks = [];
        for ($d = $mois->copy()->startOfWeek(); $d <= $mois->copy()->endOfMonth()->endOfWeek(); $d->addDay()) {
            $weeks[(int) floor($d->diffInDays($mois->copy()->startOfWeek(), true) / 7)][] = $d->copy();
        }
        $selection = $events->get($jour->toDateString(), collect());
        return view('audiences.index', compact('vue', 'mois', 'jour', 'events', 'weeks', 'selection'));
    }

    public function create(Request $r)
    {
        return view('audiences.form', ['audience' => new Audience(['affaire_id' => $r->affaire_id, 'type' => $r->query('type', 'audience'), 'statut' => 'confirmee', 'date_heure' => $r->filled('d') ? Carbon::parse($r->d)->setTime(9, 0) : now()->addDay()->setTime(9, 0)]),
            'affaires' => Affaire::visibleTo(auth()->user())->where('statut', '!=', 'cloturee')->orderBy('reference')->get()]);
    }

    public function store(Request $r)
    {
        $a = Audience::create($this->validated($r));
        ActivityLog::record('Audience/échéance ajoutée : :reference', ['reference' => $a->affaire->reference]);
        return redirect()->route('audiences.index', ['m' => $a->date_heure->format('Y-m'), 'd' => $a->date_heure->toDateString()])->with('success', __('Enregistré.'));
    }

    public function edit(Audience $audience)
    {
        abort_unless(auth()->user()->canAccessAffaire($audience->affaire), 403);
        return view('audiences.form', ['audience' => $audience, 'affaires' => Affaire::visibleTo(auth()->user())->orderBy('reference')->get()]);
    }

    public function update(Request $r, Audience $audience)
    {
        abort_unless(auth()->user()->canAccessAffaire($audience->affaire), 403);
        $audience->update($this->validated($r));
        return redirect()->route('audiences.index', ['m' => $audience->date_heure->format('Y-m'), 'd' => $audience->date_heure->toDateString()])->with('success', __('Modifications enregistrées.'));
    }

    public function toggle(Audience $audience)
    {
        abort_unless(auth()->user()->canAccessAffaire($audience->affaire), 403);
        $audience->update(['visible_client' => !$audience->visible_client]);
        return back();
    }

    public function destroy(Audience $audience)
    {
        abort_unless(auth()->user()->canAccessAffaire($audience->affaire), 403);
        $audience->delete();
        return redirect()->route('audiences.index')->with('success', __('Supprimé.'));
    }

    private function validated(Request $r): array
    {
        $d = $r->validate([
            'affaire_id' => 'required|exists:affaires,id', 'type' => 'required|in:audience,echeance',
            'date' => 'required|date', 'heure' => 'required|date_format:H:i',
            'lieu' => 'nullable|string|max:200', 'description' => 'nullable|string|max:2000',
            'statut' => 'required|in:confirmee,a_confirmer',
        ]);
        abort_unless(auth()->user()->canAccessAffaire(Affaire::findOrFail($d['affaire_id'])), 403);
        return [
            'affaire_id' => $d['affaire_id'], 'type' => $d['type'], 'date_heure' => $d['date'] . ' ' . $d['heure'],
            'lieu' => $d['lieu'] ?? null, 'description' => $d['description'] ?? null, 'statut' => $d['statut'],
            'visible_client' => $r->boolean('visible_client'),
        ];
    }
}
