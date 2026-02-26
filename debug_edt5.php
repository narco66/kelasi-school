<?php
require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

use App\Domains\Timetable\Models\Seance;

$seances = Seance::where('classe_id', 4)->where('statut', 'publie')
    ->with(['matiere:id,libelle,couleur','enseignant:id,nom,prenom','salle:id,libelle,code'])
    ->get();

foreach ($seances as $s) {
    echo "Seance {$s->id}: creneau={$s->creneau_id}, matiere=" . ($s->matiere?->libelle ?? 'NULL') 
         . ", enseignant=" . ($s->enseignant?->prenom ?? 'NULL') . " " . ($s->enseignant?->nom ?? '')
         . ", couleur=" . ($s->matiere?->couleur ?? 'NULL') . PHP_EOL;
}

// Check the HTML output for one seance card
$color = $seances->first()?->matiere?->couleur ?? '#6366f1';
echo PHP_EOL . "Color value: '$color'" . PHP_EOL;
echo "CSS background: '{$color}15'" . PHP_EOL;
echo "Valid 8-digit hex: " . (preg_match('/^#[0-9a-fA-F]{6}$/', $color) ? 'YES (6-digit)' : 'NO') . PHP_EOL;
