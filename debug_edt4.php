<?php
require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

use App\Domains\Core\Models\Classe;
use App\Domains\Core\Models\Etablissement;
use App\Domains\Core\Models\AnneeScolaire;
use App\Domains\Timetable\Models\Seance;
use App\Domains\Timetable\Models\CreneauHoraire;
use Barryvdh\DomPDF\Facade\Pdf;

$classeId = 4; $etablissementId = 1; $anneeId = 1; $statut = 'publie';

$classe = Classe::where('id', $classeId)->with('niveau')->first();
$anneeActive = AnneeScolaire::find($anneeId);
$etablissement = Etablissement::find($etablissementId);

$creneaux = CreneauHoraire::where('annee_scolaire_id', $anneeId)->where('etablissement_id', $etablissementId)->orderBy('jour_semaine')->orderBy('heure_debut')->get();
$seancesByCreneauId = Seance::where('classe_id', $classeId)->where('statut', $statut)->with(['matiere:id,libelle,couleur','enseignant:id,nom,prenom','salle:id,libelle,code'])->get()->keyBy('creneau_id');
$timeSlots = $creneaux->unique(fn($c) => $c->heure_debut.'|'.$c->heure_fin)->sortBy('heure_debut')->values();
$dayNums = $creneaux->pluck('jour_semaine')->unique()->sort()->values();
$dayNames = [1=>'Lundi',2=>'Mardi',3=>'Mercredi',4=>'Jeudi',5=>'Vendredi',6=>'Samedi'];
$creneauGrid = [];
foreach ($creneaux as $c) {
    $key = $c->heure_debut.'|'.$c->heure_fin;
    $creneauGrid[$key][$c->jour_semaine] = $c->id;
}

$pdf = Pdf::loadView('pdf.edt', compact('classe','anneeActive','etablissement','seancesByCreneauId','timeSlots','dayNums','dayNames','creneauGrid','statut'))
    ->setPaper('a4', 'landscape')
    ->setOption('defaultFont', 'DejaVu Sans')
    ->setOption('isHtml5ParserEnabled', true);

$content = $pdf->output();
file_put_contents('C:/Users/HP/Desktop/edt_debug.pdf', $content);
echo "PDF size: " . strlen($content) . " bytes, saved to Desktop" . PHP_EOL;
