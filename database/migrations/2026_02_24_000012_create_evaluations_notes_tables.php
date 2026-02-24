<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('evaluations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('classe_id')->constrained('classes')->cascadeOnDelete();
            $table->foreignId('matiere_id')->constrained('matieres')->cascadeOnDelete();
            $table->foreignId('periode_id')->constrained('periodes')->cascadeOnDelete();
            $table->foreignId('type_evaluation_id')->constrained('type_evaluations')->cascadeOnDelete();
            $table->string('libelle', 200)->nullable();
            $table->date('date_eval');
            $table->decimal('bareme', 5, 2)->default(20);
            $table->enum('statut', ['brouillon', 'soumis', 'valide', 'verrouille'])->default('brouillon');
            $table->foreignId('user_createur_id')->constrained('users');
            $table->foreignId('user_validateur_id')->nullable()->constrained('users');
            $table->timestamp('date_validation')->nullable();
            $table->timestamps();

            $table->index(['classe_id', 'matiere_id', 'periode_id']);
            $table->index('statut');
        });

        Schema::create('notes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('evaluation_id')->constrained('evaluations')->cascadeOnDelete();
            $table->foreignId('eleve_id')->constrained('eleves')->cascadeOnDelete();
            $table->decimal('valeur', 5, 2)->nullable();
            $table->enum('code_absence', ['ABS', 'EXC', 'NE'])->nullable();
            $table->text('appreciation')->nullable();
            $table->boolean('est_rattrapage')->default(false);
            $table->timestamps();

            $table->unique(['evaluation_id', 'eleve_id']);
            $table->index('eleve_id');
        });

        Schema::create('note_audit_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('note_id')->constrained('notes')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users');
            $table->decimal('ancienne_valeur', 5, 2)->nullable();
            $table->decimal('nouvelle_valeur', 5, 2)->nullable();
            $table->string('ancienne_absence', 5)->nullable();
            $table->string('nouvelle_absence', 5)->nullable();
            $table->text('justification');
            $table->string('ip', 50)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('note_audit_logs');
        Schema::dropIfExists('notes');
        Schema::dropIfExists('evaluations');
    }
};
