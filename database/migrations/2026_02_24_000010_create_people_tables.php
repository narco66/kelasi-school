<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('eleves', function (Blueprint $table) {
            $table->id();
            $table->foreignId('etablissement_id')->constrained('etablissements')->cascadeOnDelete();
            $table->string('matricule', 30)->nullable();
            $table->string('nom', 100);
            $table->string('prenom', 100);
            $table->enum('sexe', ['M', 'F']);
            $table->date('date_naissance')->nullable();
            $table->string('lieu_naissance', 100)->nullable();
            $table->text('adresse')->nullable();
            $table->string('photo_path')->nullable();
            $table->enum('statut', ['inscrit', 'transfere', 'sorti', 'diplome'])->default('inscrit');
            $table->text('notes_medicales')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['etablissement_id', 'matricule']);
            $table->index(['etablissement_id', 'statut']);
        });

        Schema::create('parents_eleves', function (Blueprint $table) {
            $table->id();
            $table->foreignId('etablissement_id')->constrained('etablissements')->cascadeOnDelete();
            $table->string('nom', 100);
            $table->string('prenom', 100);
            $table->string('telephone', 30)->nullable();
            $table->string('telephone2', 30)->nullable();
            $table->string('email')->nullable();
            $table->text('adresse')->nullable();
            $table->string('profession', 100)->nullable();
            $table->timestamps();
        });

        Schema::create('eleve_parent', function (Blueprint $table) {
            $table->id();
            $table->foreignId('eleve_id')->constrained('eleves')->cascadeOnDelete();
            $table->foreignId('parent_id')->constrained('parents_eleves')->cascadeOnDelete();
            $table->enum('lien', ['pere', 'mere', 'tuteur', 'autre'])->default('tuteur');
            $table->boolean('est_principal')->default(false);
            $table->boolean('peut_consulter')->default(true);
            $table->timestamps();

            $table->unique(['eleve_id', 'parent_id']);
        });

        Schema::create('inscriptions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('eleve_id')->constrained('eleves')->cascadeOnDelete();
            $table->foreignId('classe_id')->constrained('classes')->cascadeOnDelete();
            $table->foreignId('annee_scolaire_id')->constrained('annees_scolaires')->cascadeOnDelete();
            $table->date('date_inscription');
            $table->enum('statut', ['active', 'annulee', 'cloturee'])->default('active');
            $table->string('numero_ordre')->nullable();
            $table->text('observations')->nullable();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            // Contrainte: 1 inscription active par élève par année
            $table->unique(['eleve_id', 'annee_scolaire_id']);
            $table->index(['classe_id', 'annee_scolaire_id']);
            $table->index('statut');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('inscriptions');
        Schema::dropIfExists('eleve_parent');
        Schema::dropIfExists('parents_eleves');
        Schema::dropIfExists('eleves');
    }
};
