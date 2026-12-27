<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Document extends Model
{
    public const CATEGORIES = ['Contrat', 'Courrier officiel', 'Procès-verbal', 'Note interne', 'Pièce jointe', 'Autre'];

    protected $fillable = ['affaire_id', 'user_id', 'nom', 'categorie', 'chemin', 'mime', 'taille', 'partage_client', 'partage_le'];
    protected $casts = ['partage_client' => 'boolean', 'partage_le' => 'datetime'];

    public function affaire() { return $this->belongsTo(Affaire::class); }
    public function auteur() { return $this->belongsTo(User::class, 'user_id'); }
}
