<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('enseignants', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('etablissement_id')->constrained('etablissements')->cascadeOnDelete();
            $table->string('matricule', 30)->nullable();
            $table->string('specialite', 150)->nullable();
            $table->string('diplome', 150)->nullable();
            $table->string('type_contrat', 50)->nullable(); // CDI, CDD, vacataire
            $table->decimal('charge_horaire_max', 5, 1)->nullable(); // heures/semaine
            $table->date('date_embauche')->nullable();
            $table->timestamps();

            $table->unique(['etablissement_id', 'user_id']);
        });

        Schema::create('affectation_enseignants', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('classe_id')->constrained('classes')->cascadeOnDelete();
            $table->foreignId('matiere_id')->constrained('matieres')->cascadeOnDelete();
            $table->foreignId('annee_scolaire_id')->constrained('annees_scolaires')->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['user_id', 'classe_id', 'matiere_id', 'annee_scolaire_id'], 'affectation_unique');
            $table->index(['annee_scolaire_id', 'classe_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('affectation_enseignants');
        Schema::dropIfExists('enseignants');
    }
};
