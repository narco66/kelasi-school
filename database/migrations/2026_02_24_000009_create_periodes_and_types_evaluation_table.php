<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('periodes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('annee_scolaire_id')->constrained('annees_scolaires')->cascadeOnDelete();
            $table->string('libelle', 100); // "Trimestre 1", "Semestre 2"
            $table->date('date_debut');
            $table->date('date_fin');
            $table->integer('rang')->default(1);
            $table->boolean('est_active')->default(false);
            $table->timestamps();

            $table->unique(['annee_scolaire_id', 'rang']);
            $table->index('annee_scolaire_id');
        });

        Schema::create('type_evaluations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('etablissement_id')->constrained('etablissements')->cascadeOnDelete();
            $table->string('libelle', 100); // "Devoir", "Composition"
            $table->decimal('bareme_defaut', 5, 2)->default(20);
            $table->decimal('poids', 5, 4)->default(1.0000); // pondération
            $table->integer('nb_min_par_periode')->default(1);
            $table->timestamps();

            $table->unique(['etablissement_id', 'libelle']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('type_evaluations');
        Schema::dropIfExists('periodes');
    }
};
