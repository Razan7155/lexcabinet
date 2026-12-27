<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Encaissement extends Model
{
    protected $fillable = ['facture_id', 'date_reglement', 'mode_paiement', 'reference', 'montant', 'cree_par'];
    protected $casts = ['date_reglement' => 'date', 'montant' => 'decimal:2'];

    public function facture() { return $this->belongsTo(Facture::class); }
    public function auteur() { return $this->belongsTo(User::class, 'cree_par'); }
}
