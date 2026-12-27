<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\{DB, Schema};

return new class extends Migration
{
    public function up(): void
    {
        // Comptable : gère les honoraires et factures, sans accès au contenu juridique des dossiers.
        DB::statement("ALTER TABLE users MODIFY role ENUM('admin','associe','avocat','assistant','stagiaire','secretariat','comptable','client') NOT NULL DEFAULT 'client'");

        Schema::create('factures', function (Blueprint $t) {
            $t->id();
            $t->string('numero')->unique();
            $t->foreignId('affaire_id')->constrained()->cascadeOnDelete();
            $t->foreignId('client_id')->constrained()->cascadeOnDelete();
            $t->string('libelle');
            $t->decimal('montant_ht', 10, 2);
            $t->decimal('taux_tva', 5, 2)->default(20);
            $t->date('date_emission');
            $t->date('date_echeance')->nullable();
            $t->enum('statut', ['brouillon', 'envoyee', 'payee', 'en_retard', 'annulee'])->default('brouillon');
            $t->foreignId('cree_par')->constrained('users');
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('factures');
        DB::statement("ALTER TABLE users MODIFY role ENUM('admin','associe','avocat','assistant','stagiaire','secretariat','client') NOT NULL DEFAULT 'client'");
    }
};
