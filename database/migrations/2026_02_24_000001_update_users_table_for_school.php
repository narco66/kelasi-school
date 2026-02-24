<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('name');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->unsignedBigInteger('etablissement_id')->nullable()->after('id');
            $table->string('nom')->after('etablissement_id');
            $table->string('prenom')->after('nom');
            $table->string('telephone', 30)->nullable()->after('email');
            $table->enum('statut', ['actif', 'inactif'])->default('actif')->after('telephone');
            $table->timestamp('last_login_at')->nullable()->after('statut');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['etablissement_id', 'nom', 'prenom', 'telephone', 'statut', 'last_login_at']);
            $table->string('name')->after('id');
        });
    }
};
