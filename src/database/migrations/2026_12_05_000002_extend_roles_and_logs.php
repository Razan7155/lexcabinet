<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Nouveaux rôles : associé (avocat + gouvernance du cabinet) et stagiaire (accès restreint, lecture seule)
        DB::statement("ALTER TABLE users MODIFY role ENUM('admin','associe','avocat','assistant','stagiaire','client') NOT NULL DEFAULT 'client'");

        // Les entrées du journal gardent désormais une clé traduisible + ses paramètres, au lieu d'une phrase figée en français
        Schema::table('activity_logs', function (Blueprint $t) {
            $t->json('params')->nullable()->after('action');
        });
    }

    public function down(): void
    {
        Schema::table('activity_logs', fn(Blueprint $t) => $t->dropColumn('params'));
        DB::statement("ALTER TABLE users MODIFY role ENUM('admin','avocat','assistant','client') NOT NULL DEFAULT 'client'");
    }
};
