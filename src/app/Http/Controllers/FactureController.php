<?php

namespace App\Http\Controllers;

use App\Models\{Affaire, ActivityLog, Encaissement, Facture, Setting};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Response;

/** Honoraires et facturation : réservé au comptable (gestion) ; l'avocat et le client consultent leurs propres factures. */
class FactureController extends Controller
{
    public function index(Request $r)
    {
        $u = auth()->user();
        $base = Facture::query()
            ->when($u->isClient(), fn($q) => $q->where('client_id', $u->effectiveClientProfile()?->id ?? 0)->where('statut', '!=', 'brouillon'))
            ->when($u->role === 'avocat', fn($q) => $q->whereHas('affaire', fn($a) => $a->where('avocat_id', $u->id)));

        $counts = (clone $base)->selectRaw('statut, count(*) c')->groupBy('statut')->pluck('c', 'statut');
        $factures = (clone $base)->with(['affaire', 'client'])
            ->when($r->statut, fn($q, $s) => $q->where('statut', $s))
            ->latest('date_emission')->paginate(10)->withQueryString();

        return view('factures.index', compact('factures', 'counts'));
    }

    /** Export CSV des factures : lisible directement dans Excel (séparateur « ; », UTF-8 avec BOM, nombres à la française). */
    public function export(Request $r)
    {
        $u = auth()->user();
        abort_unless($u->allows('factures.manage') || $u->isAdmin() || $u->isAssocie(), 403);
        $factures = Facture::with(['affaire', 'client'])->when($r->statut, fn($q, $s) => $q->where('statut', $s))->orderBy('date_emission')->get();
        $regles = Encaissement::query()->selectRaw('facture_id, SUM(montant) as total')->groupBy('facture_id')->pluck('total', 'facture_id');

        return Response::streamDownload(function () use ($factures, $regles) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // BOM UTF-8 : Excel affiche correctement les accents (é, è, à, arabe…)
            $ligne = fn(array $cells) => fputcsv($out, $cells, ';', '"', '');
            $nb = fn($v) => number_format((float) $v, 2, ',', '');
            // Protège contre l'injection de formules (=, +, -, @) quand le fichier est ouvert dans Excel.
            $txt = fn($v) => preg_match('/^[=+\-@\t\r]/', (string) $v) ? "'" . $v : (string) $v;

            $ligne([__('Numéro'), __("Date d'émission"), __("Date d'échéance"), __('Client'), 'ICE', __('Affaire'), __('Libellé'), __('Type'),
                __('Montant HT'), __('TVA') . ' %', __('Montant TVA'), __('Montant TTC'), __('Montant réglé'), __('Reste à payer'), __('Statut')]);

            $tot = ['ht' => 0, 'tva' => 0, 'ttc' => 0, 'regle' => 0, 'reste' => 0];
            foreach ($factures as $f) {
                $ht = (float) $f->montant_ht; $ttc = $f->montant_ttc; $tva = round($ttc - $ht, 2);
                $regle = (float) ($regles[$f->id] ?? 0); $reste = round($ttc - $regle, 2);
                $statut = in_array($f->statut, ['brouillon', 'annulee'], true) || $regle <= 0 ? $f->statut_label : ($reste <= 0.004 ? __('Payée') : __('Partiellement payée'));
                foreach (['ht' => $ht, 'tva' => $tva, 'ttc' => $ttc, 'regle' => $regle, 'reste' => $reste] as $k => $v) $tot[$k] += $v;

                $ligne([$txt($f->numero), $f->date_emission->format('d/m/Y'), $f->date_echeance?->format('d/m/Y'), $txt($f->client->nom_complet),
                    $f->client->personne_morale ? $txt($f->client->ice) : '', $txt($f->affaire->reference), $txt($f->libelle), __($f->type_label),
                    $nb($ht), $nb($f->taux_tva), $nb($tva), $nb($ttc), $nb($regle), $nb($reste), __($statut)]);
            }
            $ligne(['TOTAL', '', '', '', '', '', '', '', $nb($tot['ht']), '', $nb($tot['tva']), $nb($tot['ttc']), $nb($tot['regle']), $nb($tot['reste']), '']);
            fclose($out);
        }, 'factures_' . now()->format('Y-m-d') . '.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function create(Request $r)
    {
        return view('factures.form', ['facture' => new Facture(['statut' => 'brouillon', 'type' => 'honoraires_forfait', 'date_emission' => now(), 'taux_tva' => 20, 'affaire_id' => $r->affaire_id]),
            'affaires' => Affaire::with('client')->orderBy('reference')->get()]);
    }

    public function store(Request $r)
    {
        $d = $this->validated($r);
        $affaire = Affaire::findOrFail($d['affaire_id']);
        $facture = Facture::create($d + ['numero' => $this->nextNumero(), 'client_id' => $affaire->client_id, 'cree_par' => auth()->id()]);
        ActivityLog::record('Facture créée : :numero', ['numero' => $facture->numero]);
        return redirect()->route('factures.show', $facture)->with('success', __('Facture créée.'));
    }

    public function show(Facture $facture)
    {
        $this->authorizeView($facture);
        $facture->load('encaissements.auteur');
        return view('factures.show', compact('facture'));
    }

    /** Facture au format PDF (A4) : ouverte dans le navigateur, ou téléchargée avec ?telecharger=1. */
    public function pdf(Request $r, Facture $facture)
    {
        $this->authorizeView($facture);
        $facture->load(['affaire.avocat', 'client', 'encaissements']);
        $cabinet = [
            'nom' => Setting::get('cabinet_nom', 'LexCabinet'), 'email' => Setting::get('cabinet_email'),
            'telephone' => Setting::get('cabinet_telephone'), 'adresse' => Setting::get('cabinet_adresse'),
        ];

        if (class_exists(\Mpdf\Mpdf::class)) {
            try {
                $pdf = $this->renderPdf($facture, $cabinet);
                return response($pdf, 200, [
                    'Content-Type' => 'application/pdf',
                    'Content-Disposition' => ($r->boolean('telecharger') ? 'attachment' : 'inline') . '; filename="Facture-' . $facture->numero . '.pdf"',
                ]);
            } catch (\Throwable $e) {
                report($e); // la cause exacte est consignée dans storage/logs/laravel.log
            }
        }

        // Repli : la même facture en HTML, imprimable depuis le navigateur (Ctrl+P → « Enregistrer au format PDF »).
        return view('factures.document', ['facture' => $facture, 'cabinet' => $cabinet, 'css' => null]);
    }

    private function renderPdf(Facture $facture, array $cabinet): string
    {
        $css = file_get_contents(public_path('css/facture.css'));
        $dir = storage_path('app/mpdf');
        if (!is_dir($dir)) mkdir($dir, 0775, true);

        // mPDF émet quelques avertissements PHP bénins que Laravel transformerait en exceptions : on les ignore le temps de la génération.
        set_error_handler(fn() => true);
        try {
            $mpdf = new \Mpdf\Mpdf([
                'mode' => 'utf-8', 'format' => 'A4', 'tempDir' => $dir, 'default_font' => 'dejavusans',
                'margin_left' => 15, 'margin_right' => 15, 'margin_top' => 14, 'margin_bottom' => 20,
                'autoScriptToLang' => true, 'autoLangToFont' => true,
            ]);
            if (app()->getLocale() === 'ar') $mpdf->SetDirectionality('rtl');
            $mpdf->SetTitle(__('Facture') . ' ' . $facture->numero);
            $mpdf->SetAuthor($cabinet['nom']);
            $mpdf->SetHTMLFooter('<div class="pied">' . e($cabinet['nom']) . ' — ' . e($facture->numero) . ' — {PAGENO}/{nbpg}</div>');
            $mpdf->WriteHTML(view('factures.document', ['facture' => $facture, 'cabinet' => $cabinet, 'css' => $css])->render());
            return $mpdf->Output('', 'S');
        } finally {
            restore_error_handler();
        }
    }

    private function authorizeView(Facture $facture): void
    {
        $u = auth()->user();
        abort_unless(
            $u->isComptable() || $u->isAdmin() || $u->isAssocie()
            || ($u->isAvocat() && $facture->affaire->avocat_id === $u->id)
            || ($u->isClient() && $facture->statut !== 'brouillon' && $facture->client_id === $u->effectiveClientProfile()?->id),
            403
        );
    }

    public function edit(Facture $facture)
    {
        return view('factures.form', ['facture' => $facture, 'affaires' => Affaire::with('client')->orderBy('reference')->get()]);
    }

    public function update(Request $r, Facture $facture)
    {
        $d = $this->validated($r);
        $total = round($d['montant_ht'] * (1 + $d['taux_tva'] / 100), 2);
        if ($total + 0.004 < $facture->encaissements()->sum('montant')) {
            return back()->withInput()->withErrors(['montant_ht' => __('Le montant ne peut pas être inférieur aux règlements enregistrés.')]);
        }
        // La facture suit le client de l'affaire choisie.
        $facture->update($d + ['client_id' => Affaire::findOrFail($d['affaire_id'])->client_id]);
        return redirect()->route('factures.show', $facture)->with('success', __('Facture mise à jour.'));
    }

    public function statut(Request $r, Facture $facture)
    {
        $r->validate(['statut' => 'required|in:' . implode(',', array_keys(Facture::STATUTS))]);
        $facture->update(['statut' => $r->statut]);
        ActivityLog::record('Statut de la facture :numero : :statut', ['numero' => $facture->numero, 'statut' => __($facture->statut_label)]);
        return back()->with('success', __('Statut mis à jour.'));
    }

    /** Enregistre un règlement (total ou partiel) ; passe automatiquement la facture à "Payée" une fois le solde couvert. */
    public function storeEncaissement(Request $r, Facture $facture)
    {
        abort_if(in_array($facture->statut, ['brouillon', 'annulee']), 422, __('Cette facture ne peut pas être encaissée.'));
        abort_unless(auth()->user()->allows('factures.manage') || auth()->user()->isAssocie() || auth()->user()->isAdmin(), 403);
        $d = $r->validate([
            'date_reglement' => 'required|date',
            'mode_paiement' => 'required|string|max:100',
            'reference' => 'nullable|string|max:100',
            'montant' => 'required|numeric|min:0.01|max:' . max(0.01, $facture->reste_a_payer),
        ]);
        Encaissement::create($d + ['facture_id' => $facture->id, 'cree_par' => auth()->id()]);
        $facture->refresh();
        if ($facture->reste_a_payer <= 0.004 && $facture->statut !== 'payee') {
            $facture->update(['statut' => 'payee']);
        }
        ActivityLog::record('Règlement enregistré pour la facture :numero : :montant MAD', ['numero' => $facture->numero, 'montant' => number_format($d['montant'], 2)]);
        return back()->with('success', __('Règlement enregistré.'));
    }

    /** Trace une relance (sans envoi d'e-mail réel) pour une facture en retard. */
    public function relancer(Facture $facture)
    {
        ActivityLog::record('Relance envoyée pour la facture :numero', ['numero' => $facture->numero]);
        return back()->with('success', __('Relance enregistrée.'));
    }

    private function validated(Request $r): array
    {
        return $r->validate([
            'affaire_id' => 'required|exists:affaires,id',
            'libelle' => 'required|string|max:200',
            'type' => 'required|in:' . implode(',', array_keys(Facture::TYPES)),
            'montant_ht' => 'required|numeric|min:0',
            'taux_tva' => 'required|numeric|min:0|max:100',
            'date_emission' => 'required|date',
            'date_echeance' => 'nullable|date|after_or_equal:date_emission',
            'statut' => 'required|in:' . implode(',', array_keys(Facture::STATUTS)),
        ]);
    }

    private function nextNumero(): string
    {
        $n = Facture::whereYear('created_at', now()->year)->count() + 1;
        do { $num = sprintf('FA-%d-%04d', now()->year, $n++); } while (Facture::where('numero', $num)->exists());
        return $num;
    }
}
