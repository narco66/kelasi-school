<?php
require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

use App\Domains\Timetable\Models\Seance;
use App\Domains\Core\Models\AnneeScolaire;
use App\Domains\Timetable\Models\CreneauHoraire;

$classeId        = 4;
$etablissementId = 1;
$anneeId         = 1;
$statut          = 'publie';

$creneaux = CreneauHoraire::where('annee_scolaire_id', $anneeId)
    ->where('etablissement_id', $etablissementId)
    ->orderBy('jour_semaine')->orderBy('heure_debut')->get();
echo "Creneaux count: " . $creneaux->count() . PHP_EOL;

$seancesByCreneauId = Seance::where('classe_id', $classeId)
    ->where('statut', $statut)
    ->with(['matiere:id,libelle,couleur','enseignant:id,nom,prenom','salle:id,libelle,code'])
    ->get()->keyBy('creneau_id');
echo "Seances count: " . $seancesByCreneauId->count() . PHP_EOL;

$keys = $seancesByCreneauId->keys()->toArray();
echo "Seance creneau_ids: " . implode(', ', $keys) . PHP_EOL;
echo "Key type: " . gettype($keys[0] ?? 'none') . PHP_EOL;

$timeSlots = $creneaux->unique(fn($c) => $c->heure_debut.'|'.$c->heure_fin)->sortBy('heure_debut')->values();
echo "TimeSlots count: " . $timeSlots->count() . PHP_EOL;

$creneauGrid = [];
foreach ($creneaux as $c) {
    $key = $c->heure_debut.'|'.$c->heure_fin;
    $creneauGrid[$key][$c->jour_semaine] = $c->id;
    echo "  Grid: $key jour={$c->jour_semaine} creneauId={$c->id} (type=" . gettype($c->id) . ")" . PHP_EOL;
}

$dayNums = $creneaux->pluck('jour_semaine')->unique()->sort()->values();
echo "Days: " . implode(', ', $dayNums->toArray()) . PHP_EOL;

$hits = 0;
foreach ($timeSlots as $slot) {
    $timeKey = $slot->heure_debut.'|'.$slot->heure_fin;
    foreach ($dayNums as $dn) {
        $creneauId = $creneauGrid[$timeKey][$dn] ?? null;
        $seance    = $creneauId ? ($seancesByCreneauId[$creneauId] ?? null) : null;
        if ($seance) { $hits++; echo "  HIT: $timeKey jour=$dn crId=$creneauId mat={$seance->matiere?->libelle}" . PHP_EOL; }
    }
}
echo "Hits in grid: $hits" . PHP_EOL;

// Show first seance raw data
$first = Seance::where('classe_id', $classeId)->where('statut', $statut)->first();
echo "First seance creneau_id: " . $first?->creneau_id . " type=" . gettype($first?->creneau_id) . PHP_EOL;
echo "heure_debut of first creneau: " . CreneauHoraire::find($first?->creneau_id)?->heure_debut . PHP_EOL;
