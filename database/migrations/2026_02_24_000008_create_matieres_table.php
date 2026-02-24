<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('matieres', function (Blueprint $table) {
            $table->id();
            $table->foreignId('etablissement_id')->constrained('etablissements')->cascadeOnDelete();
            $table->foreignId('cycle_id')->constrained('cycles')->cascadeOnDelete();
            $table->string('code', 20);
            $table->string('libelle', 150);
            $table->enum('type', ['fondamentale', 'optionnelle', 'activite'])->default('fondamentale');
            $table->string('couleur', 7)->nullable(); // hex color for timetable
            $table->timestamps();

            $table->unique(['etablissement_id', 'code']);
            $table->index(['etablissement_id', 'cycle_id']);
        });

        Schema::create('coefficient_matieres', function (Blueprint $table) {
            $table->id();
            $table->foreignId('matiere_id')->constrained('matieres')->cascadeOnDelete();
            $table->foreignId('annee_scolaire_id')->constrained('annees_scolaires')->cascadeOnDelete();
            $table->unsignedBigInteger('niveau_id')->nullable();
            $table->unsignedBigInteger('classe_id')->nullable();
            $table->decimal('coefficient', 5, 2)->default(1);
            $table->boolean('obligatoire')->default(true);
            $table->timestamps();

            // XOR: soit niveau, soit classe
            $table->foreign('niveau_id')->references('id')->on('niveaux')->cascadeOnDelete();
            $table->foreign('classe_id')->references('id')->on('classes')->cascadeOnDelete();
            $table->index(['matiere_id', 'annee_scolaire_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('coefficient_matieres');
        Schema::dropIfExists('matieres');
    }
};
