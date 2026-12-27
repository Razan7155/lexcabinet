<?php

namespace App\Http\Controllers;

use App\Models\{ActivityLog, Affaire, Audience, Client, Document, Facture, Suivi, User};

class DashboardController extends Controller
{
    public function index()
    {
        $u = auth()->user();

        if ($u->canManageUsers()) {
            $counts = Affaire::selectRaw('statut, count(*) c')->groupBy('statut')->pluck('c', 'statut');
            return view('dashboard.admin', [
                'users' => User::count(),
                'clients' => Client::count(),
                'enCours' => $counts['en_cours'] ?? 0,
                'cloturees' => $counts['cloturee'] ?? 0,
                'counts' => $counts,
                'logs' => ActivityLog::with('user')->latest()->take(6)->get(),
            ]);
        }

        if ($u->isClient()) {
            $affaires = $u->portalAffaires();
            $ids = (clone $affaires)->pluck('id');
            return view('dashboard.client', [
                'actives' => (clone $affaires)->where('statut', '!=', 'cloturee')->count(),
                'prochaine' => Audience::whereIn('affaire_id', $ids)->where('visible_client', true)->where('date_heure', '>=', now())->orderBy('date_heure')->first(),
                'nbDocs' => Document::whereIn('affaire_id', $ids)->where('partage_client', true)->count(),
                'suivis' => Suivi::with('affaire')->whereIn('affaire_id', $ids)->where('visible_client', true)->latest()->take(3)->get(),
                'docs' => Document::with('affaire')->whereIn('affaire_id', $ids)->where('partage_client', true)->latest('partage_le')->take(4)->get(),
                'factures' => Facture::where('client_id', $u->effectiveClientProfile()?->id ?? 0)->where('statut', '!=', 'brouillon')->latest('date_emission')->take(4)->get(),
            ]);
        }

        if ($u->isComptable()) {
            return view('dashboard.comptable', [
                'enAttente' => Facture::whereIn('statut', ['brouillon', 'envoyee'])->count(),
                'enRetard' => Facture::where('statut', 'en_retard')->count(),
                'impaye' => Facture::whereIn('statut', ['envoyee', 'en_retard'])->get()->sum('reste_a_payer'),
                'encaisseMois' => \App\Models\Encaissement::whereMonth('date_reglement', now()->month)->whereYear('date_reglement', now()->year)->sum('montant'),
                'recentes' => Facture::with(['affaire', 'client'])->latest('date_emission')->take(5)->get(),
            ]);
        }

        if ($u->isSecretariat()) {
            $aud = Audience::with('affaire');
            return view('dashboard.secretariat', [
                'semaine' => (clone $aud)->where('type', 'audience')->whereBetween('date_heure', [now()->startOfWeek(), now()->endOfWeek()])->count(),
                'echeances' => (clone $aud)->where('type', 'echeance')->whereBetween('date_heure', [now(), now()->addDays(14)])->count(),
                'aujourdhui' => (clone $aud)->whereDate('date_heure', now()->toDateString())->count(),
                'prochaines' => (clone $aud)->where('date_heure', '>=', now())->orderBy('date_heure')->take(8)->get(),
            ]);
        }

        // Avocat / assistant juridique / stagiaire
        $mine = $u->isAvocat() ? Affaire::where('avocat_id', $u->id) : Affaire::visibleTo($u);
        $ids = (clone $mine)->pluck('id');
        $aud = Audience::with('affaire')->whereIn('affaire_id', $ids);
        return view('dashboard.staff', [
            'nbClients' => (clone $mine)->distinct()->count('client_id'),
            'enCours' => (clone $mine)->where('statut', 'en_cours')->count(),
            'cloturees' => (clone $mine)->where('statut', 'cloturee')->count(),
            'semaine' => (clone $aud)->where('type', 'audience')->whereBetween('date_heure', [now()->startOfWeek(), now()->endOfWeek()])->count(),
            'echeances' => (clone $aud)->where('type', 'echeance')->whereBetween('date_heure', [now(), now()->addDays(14)])->count(),
            'recentes' => (clone $mine)->with('client')->latest()->take(4)->get(),
            'prochaines' => (clone $aud)->where('date_heure', '>=', now())->orderBy('date_heure')->take(5)->get(),
        ]);
    }
}
