<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Permet à un client "personne morale" d'avoir plusieurs contacts autorisés (titulaire principal + mandataires),
        // sans modifier la relation existante clients.user_id qui reste le titulaire principal (compatibilité).
        Schema::create('client_contacts', function (Blueprint $t) {
            $t->foreignId('client_id')->constrained()->cascadeOnDelete();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->enum('role', ['titulaire', 'mandataire'])->default('mandataire');
            $t->timestamps();
            $t->primary(['client_id', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('client_contacts');
    }
};
