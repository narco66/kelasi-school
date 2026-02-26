<?php
require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

use App\Domains\Timetable\Models\Seance;
use App\Domains\Core\Models\Classe;
use App\Domains\Core\Models\AnneeScolaire;
use App\Domains\Timetable\Models\CreneauHoraire;

$classeId = 4;

$classe = Classe::find($classeId);
echo "Classe: " . ($classe ? $classe->libelle : 'NOT FOUND') . PHP_EOL;
echo "Etablissement ID: " . ($classe?->etablissement_id) . PHP_EOL;

$anneeActive = AnneeScolaire::where('etablissement_id', $classe?->etablissement_id)
    ->where('statut', 'active')->first();
echo "Année active ID: " . ($anneeActive?->id) . " code: " . ($anneeActive?->code) . PHP_EOL;

// Count seances by statut
$counts = Seance::where('classe_id', $classeId)
    ->selectRaw('statut, count(*) as nb')
    ->groupBy('statut')
    ->get();
echo "Séances par statut:" . PHP_EOL;
foreach ($counts as $c) {
    echo "  - {$c->statut}: {$c->nb}" . PHP_EOL;
}

// Count creneaux
$anneeId = $anneeActive?->id;
$creneaux = CreneauHoraire::where('annee_scolaire_id', $anneeId)
    ->where('etablissement_id', $classe?->etablissement_id)
    ->count();
echo "Créneaux pour année {$anneeId}: {$creneaux}" . PHP_EOL;

// Check seances for publie and brouillon
$publie   = Seance::where('classe_id', $classeId)->where('statut', 'publie')->count();
$brouillon= Seance::where('classe_id', $classeId)->where('statut', 'brouillon')->count();
echo "publie: $publie, brouillon: $brouillon" . PHP_EOL;
