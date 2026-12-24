<?php

namespace App\Console\Commands;

use App\Models\{Setting, User};
use Database\Seeders\DatabaseSeeder;
use Illuminate\Console\Command;

class LexInstall extends Command
{
    protected $signature = 'lex:install {--demo : Charger les données de démonstration} {--admin-email=} {--admin-password=}';
    protected $description = 'Migre la base et crée le premier administrateur (ou les données de démonstration).';

    public function handle(): int
    {
        $this->call('migrate', ['--force' => true]);

        if (User::count() > 0) {
            $this->info('Base déjà initialisée.');
            return self::SUCCESS;
        }

        if ($this->option('demo')) {
            $this->call('db:seed', ['--class' => DatabaseSeeder::class, '--force' => true]);
            $this->warn('Données de démonstration chargées (mot de passe : Password123). À désactiver en production.');
            return self::SUCCESS;
        }

        $email = $this->option('admin-email');
        $pass = $this->option('admin-password');
        if (!$email || !$pass || strlen($pass) < 8) {
            $this->error('Aucun administrateur créé : définissez ADMIN_EMAIL et ADMIN_PASSWORD (8 caractères min.).');
            return self::FAILURE;
        }
        User::create(['prenom' => 'Administrateur', 'nom' => 'LexCabinet', 'email' => $email, 'password' => $pass, 'role' => 'admin', 'is_active' => true]);
        Setting::put('cabinet_nom', 'LexCabinet');
        Setting::put('langue_defaut', 'fr');
        $this->info("Administrateur créé : $email");
        return self::SUCCESS;
    }
}
