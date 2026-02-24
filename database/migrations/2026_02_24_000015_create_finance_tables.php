<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('frais', function (Blueprint $table) {
            $table->id();
            $table->foreignId('etablissement_id')->constrained('etablissements')->cascadeOnDelete();
            $table->string('code', 30);
            $table->string('libelle', 150);
            $table->enum('periodicite', ['unique', 'mensuel', 'trimestriel', 'semestriel', 'annuel'])->default('annuel');
            $table->decimal('montant_defaut', 12, 2)->default(0);
            $table->boolean('obligatoire')->default(true);
            $table->string('compte_comptable', 30)->nullable();
            $table->timestamps();

            $table->unique(['etablissement_id', 'code']);
        });

        Schema::create('tarification_frais', function (Blueprint $table) {
            $table->id();
            $table->foreignId('frais_id')->constrained('frais')->cascadeOnDelete();
            $table->foreignId('annee_scolaire_id')->constrained('annees_scolaires')->cascadeOnDelete();
            $table->unsignedBigInteger('niveau_id')->nullable();
            $table->unsignedBigInteger('classe_id')->nullable();
            $table->decimal('montant', 12, 2);
            $table->boolean('obligatoire')->default(true);
            $table->timestamps();

            $table->foreign('niveau_id')->references('id')->on('niveaux')->cascadeOnDelete();
            $table->foreign('classe_id')->references('id')->on('classes')->cascadeOnDelete();
            $table->index(['frais_id', 'annee_scolaire_id']);
        });

        Schema::create('factures', function (Blueprint $table) {
            $table->id();
            $table->foreignId('eleve_id')->constrained('eleves')->cascadeOnDelete();
            $table->foreignId('inscription_id')->constrained('inscriptions')->cascadeOnDelete();
            $table->foreignId('annee_scolaire_id')->constrained('annees_scolaires')->cascadeOnDelete();
            $table->string('reference', 50)->unique();
            $table->date('date_emission');
            $table->date('date_echeance')->nullable();
            $table->decimal('montant_total', 12, 2)->default(0);
            $table->decimal('montant_remise', 12, 2)->default(0);
            $table->decimal('montant_du', 12, 2)->default(0);
            $table->decimal('montant_paye', 12, 2)->default(0);
            $table->enum('statut', ['brouillon', 'emise', 'partielle', 'payee', 'annulee'])->default('brouillon');
            $table->text('notes')->nullable();
            $table->foreignId('user_id')->constrained('users');
            $table->timestamps();

            $table->index(['eleve_id', 'annee_scolaire_id']);
            $table->index('statut');
        });

        Schema::create('paiements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('facture_id')->constrained('factures')->cascadeOnDelete();
            $table->date('date_paiement');
            $table->decimal('montant', 12, 2);
            $table->enum('mode', ['cash', 'mobile_money', 'carte', 'virement', 'cheque'])->default('cash');
            $table->string('reference_externe', 100)->nullable();
            $table->string('numero_recu', 50)->unique()->nullable();
            $table->enum('statut', ['valide', 'annule', 'rembourse'])->default('valide');
            $table->text('notes')->nullable();
            $table->foreignId('user_encaisseur_id')->constrained('users');
            $table->timestamps();

            $table->index(['facture_id', 'statut']);
        });

        Schema::create('remise_bourses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('eleve_id')->constrained('eleves')->cascadeOnDelete();
            $table->foreignId('annee_scolaire_id')->constrained('annees_scolaires')->cascadeOnDelete();
            $table->enum('type', ['remise', 'bourse', 'exoneration'])->default('remise');
            $table->enum('mode_calcul', ['montant', 'pourcentage'])->default('montant');
            $table->decimal('valeur', 10, 2);
            $table->text('justification');
            $table->boolean('est_valide')->default(false);
            $table->foreignId('user_validateur_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['eleve_id', 'annee_scolaire_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('remise_bourses');
        Schema::dropIfExists('paiements');
        Schema::dropIfExists('factures');
        Schema::dropIfExists('tarification_frais');
        Schema::dropIfExists('frais');
    }
};
