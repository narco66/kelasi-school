<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('etablissements', function (Blueprint $table) {
            $table->id();
            $table->string('nom');
            $table->string('sigle', 30)->nullable();
            $table->string('logo_path')->nullable();
            $table->text('adresse')->nullable();
            $table->string('ville', 100)->nullable();
            $table->string('pays', 100)->default('RDC');
            $table->string('telephone', 30)->nullable();
            $table->string('email')->nullable();
            $table->string('devise', 10)->default('XAF');
            $table->string('langue', 10)->default('fr');
            $table->text('signataire_direction')->nullable();
            $table->string('signataire_titre')->nullable();
            $table->enum('statut', ['actif', 'inactif'])->default('actif');
            $table->timestamps();
        });

        // Add FK after etablissements table created
        Schema::table('users', function (Blueprint $table) {
            $table->foreign('etablissement_id')->references('id')->on('etablissements')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropForeign(['etablissement_id']);
        });
        Schema::dropIfExists('etablissements');
    }
};
