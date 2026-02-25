<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('caisses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('etablissement_id')->constrained('etablissements')->cascadeOnDelete();
            $table->foreignId('annee_scolaire_id')->constrained('annees_scolaires')->cascadeOnDelete();
            $table->date('date_ouverture');
            $table->decimal('montant_ouverture', 12, 2)->default(0);
            $table->date('date_fermeture')->nullable();
            $table->decimal('montant_fermeture', 12, 2)->nullable();
            $table->enum('statut', ['ouverte', 'fermee'])->default('ouverte');
            $table->text('notes')->nullable();
            $table->foreignId('user_ouvreur_id')->constrained('users');
            $table->foreignId('user_fermeur_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            // One open caisse per day per etablissement
            $table->unique(['etablissement_id', 'date_ouverture']);
            $table->index(['etablissement_id', 'statut']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('caisses');
    }
};
