<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bulletins', function (Blueprint $table) {
            $table->id();
            $table->foreignId('eleve_id')->constrained('eleves')->cascadeOnDelete();
            $table->foreignId('classe_id')->constrained('classes')->cascadeOnDelete();
            $table->foreignId('annee_scolaire_id')->constrained('annees_scolaires')->cascadeOnDelete();
            $table->foreignId('periode_id')->nullable()->constrained('periodes')->nullOnDelete();
            $table->enum('type', ['periodique', 'annuel'])->default('periodique');
            $table->decimal('moyenne_generale', 5, 2)->nullable();
            $table->integer('rang_general')->nullable();
            $table->integer('effectif_classe')->nullable();
            $table->decimal('moyenne_classe_min', 5, 2)->nullable();
            $table->decimal('moyenne_classe_max', 5, 2)->nullable();
            $table->decimal('moyenne_classe_moy', 5, 2)->nullable();
            $table->text('appreciation_generale')->nullable();
            $table->text('appreciation_direction')->nullable();
            $table->enum('statut', ['previsualise', 'valide', 'verrouille'])->default('previsualise');
            $table->foreignId('user_validateur_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('code_verification', 64)->unique()->nullable();
            $table->string('hash_signature', 128)->unique()->nullable();
            $table->timestamp('date_generation')->nullable();
            $table->timestamps();

            $table->unique(['eleve_id', 'annee_scolaire_id', 'periode_id', 'type'], 'bulletin_unique');
            $table->index(['classe_id', 'annee_scolaire_id', 'periode_id']);
        });

        Schema::create('decision_annuelles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('bulletin_id')->constrained('bulletins')->cascadeOnDelete();
            $table->enum('decision', ['admis', 'admis_reserves', 'redouble', 'oriente'])->default('admis');
            $table->string('mention', 50)->nullable();
            $table->text('justification')->nullable();
            $table->foreignId('user_id')->constrained('users');
            $table->timestamps();

            $table->unique('bulletin_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('decision_annuelles');
        Schema::dropIfExists('bulletins');
    }
};
