<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('classes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('etablissement_id')->constrained('etablissements')->cascadeOnDelete();
            $table->foreignId('annee_scolaire_id')->constrained('annees_scolaires')->cascadeOnDelete();
            $table->foreignId('niveau_id')->constrained('niveaux')->cascadeOnDelete();
            $table->string('libelle', 50); // "6e A", "CE1 B"
            $table->integer('capacite')->nullable();
            $table->unsignedBigInteger('prof_principal_user_id')->nullable();
            $table->timestamps();

            $table->unique(['annee_scolaire_id', 'libelle']);
            $table->index(['etablissement_id', 'annee_scolaire_id']);
            $table->foreign('prof_principal_user_id')->references('id')->on('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('classes');
    }
};
