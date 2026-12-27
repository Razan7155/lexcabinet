<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ActivityLog extends Model
{
    protected $fillable = ['user_id', 'action', 'params'];
    protected $casts = ['params' => 'array'];

    public function user() { return $this->belongsTo(User::class); }

    /** $action est une clé traduisible (ex. "Compte créé : :name"), $params ses valeurs (ex. ['name' => ...]). */
    public static function record(string $action, array $params = [], ?int $userId = null): void
    {
        static::create(['user_id' => $userId ?? auth()->id(), 'action' => $action, 'params' => $params]);
    }

    /** Texte affiché, traduit dans la langue courante. */
    public function getLabelAttribute(): string
    {
        $params = $this->params ?? [];
        // Anciennes entrées sans paramètres : « :name » est remplacé par le nom de l'utilisateur concerné.
        if (!$params && str_contains($this->action, ':name') && $this->user) $params = ['name' => $this->user->nom_complet];
        return __($this->action, $params);
    }
}
