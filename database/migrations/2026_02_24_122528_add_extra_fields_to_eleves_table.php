<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('eleves', function (Blueprint $table) {
            // lieu_naissance et notes_medicales existent déjà (migration initiale)
            $table->string('nationalite', 60)->nullable()->after('lieu_naissance');
            $table->string('geolocalisation', 255)->nullable()->after('adresse');
            $table->string('groupe_sanguin', 10)->nullable()->after('notes_medicales');
            $table->text('allergies')->nullable()->after('groupe_sanguin');
            $table->text('handicap')->nullable()->after('allergies');
        });
    }

    public function down(): void
    {
        Schema::table('eleves', function (Blueprint $table) {
            $table->dropColumn([
                'nationalite',
                'geolocalisation',
                'groupe_sanguin',
                'allergies',
                'handicap',
            ]);
        });
    }
};
