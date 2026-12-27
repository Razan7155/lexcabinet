<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use Notifiable;

    protected $fillable = ['prenom', 'nom', 'email', 'telephone', 'adresse', 'ville', 'password', 'role', 'is_active', 'must_change_password', 'permissions', 'locale'];
    protected $hidden = ['password', 'remember_token'];

    // Permissions disponibles pour l'assistant juridique (règle de gestion 12)
    public const PERMISSIONS = [
        'clients.view'    => 'Consulter les clients',
        'clients.edit'    => 'Mettre à jour les clients',
        'affaires.view'   => 'Consulter les affaires',
        'audiences.manage' => 'Gérer les audiences et échéances',
        'documents.manage' => 'Gérer les documents',
    ];

    protected function casts(): array
    {
        return ['password' => 'hashed', 'is_active' => 'boolean', 'must_change_password' => 'boolean', 'permissions' => 'array', 'last_login_at' => 'datetime'];
    }

    public function getNomCompletAttribute(): string { return trim($this->prenom . ' ' . $this->nom); }
    public function isAdmin(): bool { return $this->role === 'admin'; }
    public function isAssocie(): bool { return $this->role === 'associe'; }
    /** L'associé est un avocat copropriétaire du cabinet : mêmes droits sur les dossiers que l'avocat. */
    public function isAvocat(): bool { return in_array($this->role, ['avocat', 'associe'], true); }
    public function isAssistant(): bool { return $this->role === 'assistant'; }
    public function isStagiaire(): bool { return $this->role === 'stagiaire'; }
    /** Secrétariat / accueil : gère uniquement l'agenda (audiences et échéances), aucun accès aux dossiers. */
    public function isSecretariat(): bool { return $this->role === 'secretariat'; }
    /** Comptable : gère les honoraires et la facturation, sans accès au contenu juridique des dossiers. */
    public function isComptable(): bool { return $this->role === 'comptable'; }
    public function isClient(): bool { return $this->role === 'client'; }
    public function isStaff(): bool { return $this->role !== 'client'; }
    /** Accès restreint aux seules affaires qui lui ont été affectées (assistant juridique et stagiaire). */
    public function isRestrictedToAssignments(): bool { return $this->isAssistant() || $this->isStagiaire(); }
    /** Gestion des comptes et des paramètres généraux : administrateur et avocat associé. */
    public function canManageUsers(): bool { return in_array($this->role, ['admin', 'associe'], true); }

    /** Contrôle fin des droits : avocat/associé = tout, admin = lecture (hors documents), assistant = permissions choisies, stagiaire = lecture seule. */
    public function allows(string $perm): bool
    {
        // La facturation reste du ressort du comptable ; seul l'avocat associé (gouvernance) y a aussi un accès complet.
        if ($this->isAvocat()) {
            if (str_starts_with($perm, 'factures.') && $this->role !== 'associe') return str_ends_with($perm, '.view');
            return true;
        }
        if ($this->isAdmin()) return str_ends_with($perm, '.view') && $perm !== 'documents.view';
        if ($this->isStagiaire()) return str_ends_with($perm, '.view') && !str_starts_with($perm, 'factures.');
        if ($this->isSecretariat()) return in_array($perm, ['audiences.manage', 'audiences.view'], true);
        if ($this->isComptable()) return in_array($perm, ['factures.manage', 'factures.view'], true);
        if (!$this->isAssistant()) return false;
        $p = $this->permissions ?? [];
        if (in_array($perm, $p, true)) return true;
        if (str_ends_with($perm, '.view')) {
            $base = explode('.', $perm)[0];
            return in_array($base . '.edit', $p, true) || in_array($base . '.manage', $p, true);
        }
        return false;
    }

    /** Affaires du client connecté (espace personnel). */
    public function portalAffaires()
    {
        return Affaire::where('client_id', $this->effectiveClientProfile()?->id ?? 0);
    }

    /** Affaires auxquelles l'assistant juridique a été affecté. */
    public function assignedAffaires() { return $this->belongsToMany(Affaire::class, 'affaire_assistant')->withTimestamps(); }

    /** L'assistant n'accède qu'aux affaires affectées ; les autres rôles internes ne sont pas restreints ici. */
    public function canAccessAffaire(Affaire $a): bool
    {
        return !$this->isRestrictedToAssignments() || $this->assignedAffaires()->whereKey($a->id)->exists();
    }

    public function canAccessClient(Client $c): bool
    {
        return !$this->isRestrictedToAssignments() || Affaire::visibleTo($this)->where('client_id', $c->id)->exists();
    }

    public function clientProfile() { return $this->hasOne(Client::class); }

    /** Clients pour lesquels cet utilisateur est un contact autorisé (mandataire), en plus de son propre client (le cas échéant). */
    public function mandataireClients()
    {
        return $this->belongsToMany(Client::class, 'client_contacts')->wherePivot('role', 'mandataire')->withTimestamps();
    }

    /** Fiche client à utiliser pour l'espace personnel : la sienne (titulaire), ou à défaut celle d'un client pour lequel il est mandataire. */
    public function effectiveClientProfile(): ?Client
    {
        return $this->clientProfile ?? $this->mandataireClients()->where('clients.is_active', true)->first();
    }

    public function isMandataire(): bool
    {
        return !$this->clientProfile && $this->mandataireClients()->exists();
    }
    public function affaires() { return $this->hasMany(Affaire::class, 'avocat_id'); }
}
