<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\{DB, Schema};

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('clients', function (Blueprint $t) {
            $t->boolean('personne_morale')->default(false)->after('nom');
            $t->string('raison_sociale')->nullable()->after('personne_morale');
            $t->string('ice')->nullable()->after('raison_sociale'); // Identifiant Commun de l'Entreprise
            $t->string('siege_social')->nullable()->after('ice');
        });

        Schema::table('factures', function (Blueprint $t) {
            $t->enum('type', ['honoraires_forfait', 'provision', 'honoraires_debours'])->default('honoraires_forfait')->after('libelle');
        });

        // Historique des règlements (encaissements), permettant un paiement en plusieurs fois.
        Schema::create('encaissements', function (Blueprint $t) {
            $t->id();
            $t->foreignId('facture_id')->constrained()->cascadeOnDelete();
            $t->date('date_reglement');
            $t->string('mode_paiement'); // Virement bancaire, Chèque, Espèces...
            $t->string('reference')->nullable();
            $t->decimal('montant', 10, 2);
            $t->foreignId('cree_par')->constrained('users');
            $t->timestamps();
        });

        // Fonction du contact au sein de l'entreprise cliente (ex. Directrice Générale, Juriste interne).
        DB::statement("ALTER TABLE client_contacts ADD COLUMN fonction VARCHAR(150) NULL");
    }

    public function down(): void
    {
        Schema::table('client_contacts', fn(Blueprint $t) => $t->dropColumn('fonction'));
        Schema::dropIfExists('encaissements');
        Schema::table('factures', fn(Blueprint $t) => $t->dropColumn('type'));
        Schema::table('clients', fn(Blueprint $t) => $t->dropColumn(['personne_morale', 'raison_sociale', 'ice', 'siege_social']));
    }
};
