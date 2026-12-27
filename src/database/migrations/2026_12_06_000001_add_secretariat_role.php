<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // Secrétariat / accueil : agenda et prise de rendez-vous uniquement, aucun accès aux dossiers, clients ou documents.
        DB::statement("ALTER TABLE users MODIFY role ENUM('admin','associe','avocat','assistant','stagiaire','secretariat','client') NOT NULL DEFAULT 'client'");
    }

    public function down(): void
    {
        DB::statement("ALTER TABLE users MODIFY role ENUM('admin','associe','avocat','assistant','stagiaire','client') NOT NULL DEFAULT 'client'");
    }
};
