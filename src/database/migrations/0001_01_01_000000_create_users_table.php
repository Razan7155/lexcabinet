<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Remplace la migration "users" par défaut de Laravel et crée toutes les tables de LexCabinet.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('users', function (Blueprint $t) {
            $t->id();
            $t->string('prenom');
            $t->string('nom');
            $t->string('email')->unique();
            $t->string('telephone')->nullable();
            $t->string('adresse')->nullable();
            $t->string('ville')->nullable();
            $t->string('password');
            $t->enum('role', ['admin', 'avocat', 'assistant', 'client'])->default('client');
            $t->boolean('is_active')->default(true);
            $t->json('permissions')->nullable(); // permissions de l'assistant juridique
            $t->string('locale', 2)->default('fr');
            $t->timestamp('last_login_at')->nullable();
            $t->rememberToken();
            $t->timestamps();
        });

        Schema::create('password_reset_tokens', function (Blueprint $t) {
            $t->string('email')->primary();
            $t->string('token');
            $t->timestamp('created_at')->nullable();
        });

        Schema::create('sessions', function (Blueprint $t) {
            $t->string('id')->primary();
            $t->foreignId('user_id')->nullable()->index();
            $t->string('ip_address', 45)->nullable();
            $t->text('user_agent')->nullable();
            $t->longText('payload');
            $t->integer('last_activity')->index();
        });

        Schema::create('clients', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete(); // compte portail
            $t->string('prenom');
            $t->string('nom');
            $t->string('adresse')->nullable();
            $t->string('ville')->nullable();
            $t->string('telephone')->nullable();
            $t->string('email')->nullable();
            $t->boolean('is_active')->default(true);
            $t->timestamps();
        });

        Schema::create('affaires', function (Blueprint $t) {
            $t->id();
            $t->string('reference')->unique();
            $t->string('titre');
            $t->text('description')->nullable();
            $t->foreignId('client_id')->constrained()->cascadeOnDelete();
            $t->foreignId('avocat_id')->constrained('users');
            $t->date('date_ouverture');
            $t->enum('statut', ['nouvelle', 'en_cours', 'suspendue', 'cloturee'])->default('nouvelle');
            $t->timestamps();
            $t->index(['statut', 'client_id']);
        });

        Schema::create('suivis', function (Blueprint $t) {
            $t->id();
            $t->foreignId('affaire_id')->constrained()->cascadeOnDelete();
            $t->foreignId('user_id')->constrained();
            $t->string('titre')->nullable();
            $t->text('contenu');
            $t->boolean('visible_client')->default(false);
            $t->timestamps();
        });

        Schema::create('audiences', function (Blueprint $t) {
            $t->id();
            $t->foreignId('affaire_id')->constrained()->cascadeOnDelete();
            $t->enum('type', ['audience', 'echeance'])->default('audience');
            $t->dateTime('date_heure');
            $t->string('lieu')->nullable();
            $t->text('description')->nullable();
            $t->enum('statut', ['confirmee', 'a_confirmer'])->default('confirmee');
            $t->boolean('visible_client')->default(false);
            $t->timestamps();
            $t->index('date_heure');
        });

        Schema::create('documents', function (Blueprint $t) {
            $t->id();
            $t->foreignId('affaire_id')->constrained()->cascadeOnDelete();
            $t->foreignId('user_id')->constrained();
            $t->string('nom');
            $t->string('categorie');
            $t->string('chemin');
            $t->string('mime')->nullable();
            $t->unsignedBigInteger('taille')->default(0);
            $t->boolean('partage_client')->default(false);
            $t->timestamp('partage_le')->nullable();
            $t->timestamps();
        });

        Schema::create('activity_logs', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->string('action');
            $t->timestamps();
        });

        Schema::create('settings', function (Blueprint $t) {
            $t->string('key')->primary();
            $t->text('value')->nullable();
        });
    }

    public function down(): void
    {
        foreach (['settings', 'activity_logs', 'documents', 'audiences', 'suivis', 'affaires', 'clients', 'sessions', 'password_reset_tokens', 'users'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
