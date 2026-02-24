<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('absences', function (Blueprint $table) {
            $table->id();
            $table->foreignId('eleve_id')->constrained('eleves')->cascadeOnDelete();
            $table->foreignId('classe_id')->constrained('classes')->cascadeOnDelete();
            $table->foreignId('annee_scolaire_id')->constrained('annees_scolaires')->cascadeOnDelete();
            $table->date('date_absence');
            $table->enum('type', ['absence', 'retard'])->default('absence');
            $table->text('motif')->nullable();
            $table->boolean('justifiee')->default(false);
            $table->string('justificatif_path')->nullable();
            $table->foreignId('user_saisie_id')->constrained('users');
            $table->timestamps();

            $table->index(['eleve_id', 'annee_scolaire_id']);
            $table->index(['classe_id', 'date_absence']);
        });

        Schema::create('incidents_disciplinaires', function (Blueprint $table) {
            $table->id();
            $table->foreignId('eleve_id')->constrained('eleves')->cascadeOnDelete();
            $table->foreignId('classe_id')->nullable()->constrained('classes')->nullOnDelete();
            $table->date('date_incident');
            $table->text('description');
            $table->enum('gravite', ['faible', 'moyen', 'grave', 'tres_grave'])->default('faible');
            $table->string('mesure', 200)->nullable();
            $table->boolean('parent_notifie')->default(false);
            $table->foreignId('user_saisie_id')->constrained('users');
            $table->timestamps();

            $table->index(['eleve_id']);
        });

        Schema::create('notifications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_dest_id')->constrained('users')->cascadeOnDelete();
            $table->enum('canal', ['inapp', 'email', 'sms', 'whatsapp'])->default('inapp');
            $table->string('titre', 200);
            $table->text('message');
            $table->enum('statut', ['queued', 'sent', 'failed', 'read'])->default('queued');
            $table->integer('retries')->default(0);
            $table->timestamp('date_envoi')->nullable();
            $table->timestamp('date_lecture')->nullable();
            $table->string('objet_type', 100)->nullable();
            $table->unsignedBigInteger('objet_id')->nullable();
            $table->timestamps();

            $table->index(['user_dest_id', 'statut']);
            $table->index(['objet_type', 'objet_id']);
        });

        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('action', 100);
            $table->string('objet_type', 100)->nullable();
            $table->unsignedBigInteger('objet_id')->nullable();
            $table->json('ancienne_valeur')->nullable();
            $table->json('nouvelle_valeur')->nullable();
            $table->string('ip', 50)->nullable();
            $table->string('user_agent', 500)->nullable();
            $table->text('justification')->nullable();
            $table->timestamp('date_action');
            $table->timestamps();

            $table->index(['user_id', 'date_action']);
            $table->index(['objet_type', 'objet_id']);
            $table->index('action');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('audit_logs');
        Schema::dropIfExists('notifications');
        Schema::dropIfExists('incidents_disciplinaires');
        Schema::dropIfExists('absences');
    }
};
