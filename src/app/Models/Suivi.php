<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Suivi extends Model
{
    protected $fillable = ['affaire_id', 'user_id', 'titre', 'contenu', 'visible_client'];
    protected $casts = ['visible_client' => 'boolean'];

    public function affaire() { return $this->belongsTo(Affaire::class); }
    public function auteur() { return $this->belongsTo(User::class, 'user_id'); }
}
