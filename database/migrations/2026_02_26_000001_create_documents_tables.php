<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // ── 1. Catalogue des types de documents ───────────────────────────────
        Schema::create('type_documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('etablissement_id')->nullable()->constrained('etablissements')->nullOnDelete();
            $table->string('code', 20);                           // BS, AI, AE, …
            $table->string('libelle', 200);
            $table->enum('cible', ['eleve', 'enseignant', 'autre'])->default('eleve');
            $table->boolean('workflow_actif')->default(true);     // brouillon→soumis→valide vs. direct
            $table->boolean('qr_verification')->default(true);
            $table->unsignedSmallInteger('delai_validation_h')->nullable(); // SLA alerte
            $table->string('couleur', 10)->default('#6366f1');
            $table->boolean('actif')->default(true);
            $table->timestamps();

            $table->unique(['etablissement_id', 'code']);
        });

        // ── 2. Modèles / templates versionnés ─────────────────────────────────
        Schema::create('modele_documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('type_document_id')->constrained('type_documents')->cascadeOnDelete();
            $table->string('version', 20)->default('v1');         // v1, v2, …
            $table->string('template_path', 200);                 // pdf.documents.billet
            $table->boolean('actif')->default(true);
            $table->text('description')->nullable();
            $table->date('date_activation')->nullable();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        // ── 3. Séquences de numérotation (anti-collision) ─────────────────────
        Schema::create('sequence_numerotations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('etablissement_id')->constrained('etablissements')->cascadeOnDelete();
            $table->foreignId('type_document_id')->constrained('type_documents')->cascadeOnDelete();
            $table->foreignId('annee_scolaire_id')->nullable()->constrained('annees_scolaires')->nullOnDelete();
            $table->string('prefixe', 20);                        // BS, AI, AE
            $table->string('format', 50)->default('PREFIX-YYYY-######'); // pattern
            $table->unsignedBigInteger('compteur')->default(0);
            $table->boolean('actif')->default(true);
            $table->timestamps();

            $table->unique(['etablissement_id', 'type_document_id', 'annee_scolaire_id'], 'seq_num_etab_type_annee_unique');
        });

        // ── 4. Paramètres signataires ──────────────────────────────────────────
        Schema::create('signataire_params', function (Blueprint $table) {
            $table->id();
            $table->foreignId('etablissement_id')->constrained('etablissements')->cascadeOnDelete();
            $table->string('code', 30);                           // DIRECTEUR, DGA, CPE
            $table->string('nom_affiche', 200);
            $table->string('fonction_affichee', 200);
            $table->string('signature_image_path')->nullable();
            $table->string('cachet_image_path')->nullable();
            $table->boolean('actif')->default(true);
            $table->timestamps();

            $table->unique(['etablissement_id', 'code']);
        });

        // ── 5. Documents (instance générique) ─────────────────────────────────
        Schema::create('documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('etablissement_id')->constrained('etablissements')->cascadeOnDelete();
            $table->foreignId('type_document_id')->constrained('type_documents');
            $table->foreignId('modele_document_id')->nullable()->constrained('modele_documents')->nullOnDelete();
            $table->string('numero', 60)->unique();               // BS-2026-000001
            $table->enum('statut', [
                'brouillon', 'soumis', 'valide', 'imprime', 'archive', 'annule'
            ])->default('brouillon');
            $table->text('motif_annulation')->nullable();
            $table->timestamp('date_soumission')->nullable();
            $table->timestamp('date_validation')->nullable();
            $table->timestamp('date_impression')->nullable();
            $table->timestamp('date_archivage')->nullable();
            $table->string('pdf_path')->nullable();
            $table->char('uid_verification', 36)->unique();       // UUID v4
            $table->string('signature_hmac', 64);                 // HMAC-SHA256
            $table->foreignId('created_by')->constrained('users');
            $table->foreignId('validated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('printed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('annule_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['etablissement_id', 'statut']);
            $table->index(['etablissement_id', 'type_document_id']);
        });

        // ── 6. Cibles d'un document ────────────────────────────────────────────
        Schema::create('document_cibles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('document_id')->constrained('documents')->cascadeOnDelete();
            $table->enum('cible_type', ['eleve', 'enseignant', 'externe'])->default('eleve');
            $table->foreignId('eleve_id')->nullable()->constrained('eleves')->nullOnDelete();
            $table->foreignId('enseignant_id')->nullable()->constrained('enseignants')->nullOnDelete();
            $table->string('externe_nom', 200)->nullable();
            $table->string('externe_info', 500)->nullable();
            $table->timestamps();

            $table->index('document_id');
        });

        // ── 7. Champs dynamiques par document ─────────────────────────────────
        Schema::create('document_champs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('document_id')->constrained('documents')->cascadeOnDelete();
            $table->string('cle', 100);
            $table->text('valeur_texte')->nullable();
            $table->date('valeur_date')->nullable();
            $table->decimal('valeur_decimal', 14, 2)->nullable();
            $table->timestamps();

            $table->unique(['document_id', 'cle']);
        });

        // ── 8. Historique workflow ─────────────────────────────────────────────
        Schema::create('historique_documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('document_id')->constrained('documents')->cascadeOnDelete();
            $table->enum('action', [
                'creation', 'soumission', 'validation', 'impression',
                'archivage', 'annulation', 'consultation', 'regeneration'
            ]);
            $table->json('details')->nullable();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('ip', 50)->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['document_id', 'action']);
        });

        // ── 9. Spécialisation : billets de mouvement ───────────────────────────
        Schema::create('billet_mouvements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('document_id')->unique()->constrained('documents')->cascadeOnDelete();
            $table->foreignId('eleve_id')->constrained('eleves')->cascadeOnDelete();
            $table->foreignId('classe_id')->nullable()->constrained('classes')->nullOnDelete();
            $table->foreignId('annee_scolaire_id')->nullable()->constrained('annees_scolaires')->nullOnDelete();
            $table->enum('type_mouvement', ['sortie', 'entree', 'retard'])->default('sortie');
            $table->dateTime('date_heure_depart')->nullable();
            $table->dateTime('date_heure_retour')->nullable();
            $table->text('motif');
            $table->string('autorise_par', 200)->nullable();
            $table->string('accompagnant', 200)->nullable();
            $table->timestamps();

            $table->index('eleve_id');
        });

        // ── 10. Spécialisation : attestations d'inscription ───────────────────
        Schema::create('attestations_inscription', function (Blueprint $table) {
            $table->id();
            $table->foreignId('document_id')->unique()->constrained('documents')->cascadeOnDelete();
            $table->foreignId('eleve_id')->constrained('eleves')->cascadeOnDelete();
            $table->foreignId('classe_id')->nullable()->constrained('classes')->nullOnDelete();
            $table->foreignId('annee_scolaire_id')->nullable()->constrained('annees_scolaires')->nullOnDelete();
            $table->date('date_inscription')->nullable();
            $table->text('observation')->nullable();
            $table->boolean('blocage_impaye')->default(false);    // paramètre utilisé à la génération
            $table->timestamps();

            $table->index('eleve_id');
        });

        // ── 11. Spécialisation : attestations d'emploi ────────────────────────
        Schema::create('attestations_emploi', function (Blueprint $table) {
            $table->id();
            $table->foreignId('document_id')->unique()->constrained('documents')->cascadeOnDelete();
            $table->foreignId('enseignant_id')->constrained('enseignants')->cascadeOnDelete();
            $table->date('periode_debut')->nullable();
            $table->date('periode_fin')->nullable();
            $table->string('fonction', 200)->nullable();
            $table->string('discipline', 200)->nullable();
            $table->string('type_contrat', 100)->nullable();
            $table->timestamps();

            $table->index('enseignant_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('attestations_emploi');
        Schema::dropIfExists('attestations_inscription');
        Schema::dropIfExists('billet_mouvements');
        Schema::dropIfExists('historique_documents');
        Schema::dropIfExists('document_champs');
        Schema::dropIfExists('document_cibles');
        Schema::dropIfExists('documents');
        Schema::dropIfExists('signataire_params');
        Schema::dropIfExists('sequence_numerotations');
        Schema::dropIfExists('modele_documents');
        Schema::dropIfExists('type_documents');
    }
};
