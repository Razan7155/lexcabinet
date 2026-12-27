<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Accès de l'assistant juridique dossier par dossier (« affaires auxquelles il a accès »)
        Schema::create('affaire_assistant', function (Blueprint $t) {
            $t->foreignId('affaire_id')->constrained()->cascadeOnDelete();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->primary(['affaire_id', 'user_id']);
            $t->timestamps();
        });
        Schema::table('users', function (Blueprint $t) {
            $t->boolean('must_change_password')->default(false)->after('is_active');
        });
    }

    public function down(): void
    {
        Schema::table('users', fn(Blueprint $t) => $t->dropColumn('must_change_password'));
        Schema::dropIfExists('affaire_assistant');
    }
};
