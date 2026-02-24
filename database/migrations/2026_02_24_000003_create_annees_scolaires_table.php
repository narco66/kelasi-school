<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('annees_scolaires', function (Blueprint $table) {
            $table->id();
            $table->foreignId('etablissement_id')->constrained('etablissements')->cascadeOnDelete();
            $table->string('code', 20); // ex: 2025-2026
            $table->date('date_debut');
            $table->date('date_fin');
            $table->enum('statut', ['preparee', 'active', 'cloturee'])->default('preparee');
            $table->timestamps();

            $table->unique(['etablissement_id', 'code']);
            $table->index('statut');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('annees_scolaires');
    }
};
