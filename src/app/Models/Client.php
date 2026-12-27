<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Client extends Model
{
    protected $fillable = ['user_id', 'prenom', 'nom', 'personne_morale', 'raison_sociale', 'ice', 'siege_social', 'adresse', 'ville', 'telephone', 'email', 'is_active'];
    protected $casts = ['is_active' => 'boolean', 'personne_morale' => 'boolean'];

    public function getNomCompletAttribute(): string { return $this->personne_morale && $this->raison_sociale ? $this->raison_sociale : trim($this->prenom . ' ' . $this->nom); }
    public function user() { return $this->belongsTo(User::class); }
    public function affaires() { return $this->hasMany(Affaire::class); }
    public function factures() { return $this->hasMany(Facture::class); }

    /** Contacts autorisés pour ce client (titulaire principal + mandataires éventuels). */
    public function contacts() { return $this->belongsToMany(User::class, 'client_contacts')->withPivot('role', 'fonction')->withTimestamps(); }
}
