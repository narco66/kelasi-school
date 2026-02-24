<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cycles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('etablissement_id')->constrained('etablissements')->cascadeOnDelete();
            $table->string('libelle', 100);
            $table->integer('ordre')->default(0);
            $table->timestamps();

            $table->unique(['etablissement_id', 'libelle']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cycles');
    }
};
