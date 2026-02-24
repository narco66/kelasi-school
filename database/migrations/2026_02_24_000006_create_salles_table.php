<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('salles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('etablissement_id')->constrained('etablissements')->cascadeOnDelete();
            $table->string('code', 30);
            $table->string('libelle', 100);
            $table->enum('type_salle', ['standard', 'labo', 'informatique', 'sport', 'autre'])->default('standard');
            $table->integer('capacite')->nullable();
            $table->boolean('disponible')->default(true);
            $table->timestamps();

            $table->unique(['etablissement_id', 'code']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('salles');
    }
};
