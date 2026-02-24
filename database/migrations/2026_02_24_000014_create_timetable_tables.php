<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('creneaux_horaires', function (Blueprint $table) {
            $table->id();
            $table->foreignId('etablissement_id')->constrained('etablissements')->cascadeOnDelete();
            $table->foreignId('annee_scolaire_id')->constrained('annees_scolaires')->cascadeOnDelete();
            $table->tinyInteger('jour_semaine'); // 1=Lundi, 5=Vendredi, 6=Samedi
            $table->time('heure_debut');
            $table->time('heure_fin');
            $table->string('libelle', 50)->nullable(); // "8h-9h"
            $table->timestamps();

            $table->index(['etablissement_id', 'annee_scolaire_id']);
        });

        Schema::create('seances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('classe_id')->constrained('classes')->cascadeOnDelete();
            $table->foreignId('matiere_id')->constrained('matieres')->cascadeOnDelete();
            $table->foreignId('user_enseignant_id')->constrained('users');
            $table->foreignId('salle_id')->nullable()->constrained('salles')->nullOnDelete();
            $table->foreignId('creneau_id')->constrained('creneaux_horaires')->cascadeOnDelete();
            $table->date('date_effective')->nullable();
            $table->enum('statut', ['brouillon', 'publie', 'annule'])->default('brouillon');
            $table->integer('version')->default(1);
            $table->foreignId('user_createur_id')->constrained('users');
            $table->foreignId('user_validateur_id')->nullable()->constrained('users');
            $table->timestamps();

            // Anti-conflict indexes
            $table->index(['user_enseignant_id', 'creneau_id', 'statut']);
            $table->index(['salle_id', 'creneau_id', 'statut']);
            $table->index(['classe_id', 'creneau_id', 'statut']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('seances');
        Schema::dropIfExists('creneaux_horaires');
    }
};
