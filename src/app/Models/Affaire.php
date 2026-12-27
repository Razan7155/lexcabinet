<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class Affaire extends Model
{
    public const STATUTS = ['nouvelle' => 'Nouvelle', 'en_cours' => 'En cours', 'suspendue' => 'Suspendue', 'cloturee' => 'Clôturée'];

    protected $fillable = ['reference', 'titre', 'description', 'client_id', 'avocat_id', 'date_ouverture', 'statut'];
    protected $casts = ['date_ouverture' => 'date'];

    public function assistants() { return $this->belongsToMany(User::class, 'affaire_assistant')->withTimestamps(); }

    /** Restreint la requête aux affaires accessibles à l'utilisateur (assistant : seulement celles affectées). */
    public function scopeVisibleTo($query, User $user)
    {
        if ($user->isRestrictedToAssignments()) {
            $query->whereIn('affaires.id', DB::table('affaire_assistant')->where('user_id', $user->id)->select('affaire_id'));
        }
        return $query;
    }

    public function client() { return $this->belongsTo(Client::class); }
    public function avocat() { return $this->belongsTo(User::class, 'avocat_id'); }
    public function suivis() { return $this->hasMany(Suivi::class)->latest(); }
    public function audiences() { return $this->hasMany(Audience::class)->orderBy('date_heure'); }
    public function documents() { return $this->hasMany(Document::class)->latest(); }
    public function factures() { return $this->hasMany(Facture::class)->latest('date_emission'); }
    public function getStatutLabelAttribute(): string { return self::STATUTS[$this->statut] ?? $this->statut; }
}
