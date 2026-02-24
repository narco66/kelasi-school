<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('niveaux', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cycle_id')->constrained('cycles')->cascadeOnDelete();
            $table->string('libelle', 100);
            $table->integer('ordre')->default(0);
            $table->timestamps();

            $table->unique(['cycle_id', 'libelle']);
            $table->index('ordre');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('niveaux');
    }
};
