<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Audience extends Model
{
    protected $fillable = ['affaire_id', 'type', 'date_heure', 'lieu', 'description', 'statut', 'visible_client'];
    protected $casts = ['date_heure' => 'datetime', 'visible_client' => 'boolean'];

    public function affaire() { return $this->belongsTo(Affaire::class); }
}
