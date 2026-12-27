<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Facture extends Model
{
    public const STATUTS = ['brouillon' => 'Brouillon', 'envoyee' => 'Envoyée', 'payee' => 'Payée', 'en_retard' => 'En retard', 'annulee' => 'Annulée'];
    public const TYPES = ['honoraires_forfait' => 'Honoraires forfait', 'provision' => 'Provision', 'honoraires_debours' => 'Honoraires + débours'];

    protected $fillable = ['numero', 'affaire_id', 'client_id', 'libelle', 'type', 'montant_ht', 'taux_tva', 'date_emission', 'date_echeance', 'statut', 'cree_par'];
    protected $casts = ['date_emission' => 'date', 'date_echeance' => 'date', 'montant_ht' => 'decimal:2', 'taux_tva' => 'decimal:2'];

    public function affaire() { return $this->belongsTo(Affaire::class); }
    public function client() { return $this->belongsTo(Client::class); }
    public function auteur() { return $this->belongsTo(User::class, 'cree_par'); }
    public function encaissements() { return $this->hasMany(Encaissement::class)->orderByDesc('date_reglement'); }

    public function getMontantTtcAttribute(): float
    {
        return round((float) $this->montant_ht * (1 + (float) $this->taux_tva / 100), 2);
    }

    public function getStatutLabelAttribute(): string
    {
        return self::STATUTS[$this->statut] ?? $this->statut;
    }

    public function getTypeLabelAttribute(): string
    {
        return self::TYPES[$this->type] ?? $this->type;
    }

    public function getMontantRegleAttribute(): float
    {
        return (float) $this->encaissements()->sum('montant');
    }

    public function getResteAPayerAttribute(): float
    {
        return round($this->montant_ttc - $this->montant_regle, 2);
    }

    /** Statut affiché : nuance « Partiellement payée » entre « Envoyée » et « Payée », sans toucher au statut enregistré. */
    public function getStatutAfficheAttribute(): string
    {
        if (in_array($this->statut, ['brouillon', 'annulee'], true)) return $this->statut_label;
        if ($this->montant_regle <= 0) return $this->statut_label;
        if ($this->reste_a_payer <= 0.004) return __('Payée');
        return __('Partiellement payée');
    }
}
