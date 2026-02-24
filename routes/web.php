<?php

use App\Http\Controllers\Academic\BulletinController;
use App\Http\Controllers\Academic\EvaluationController;
use App\Http\Controllers\Academic\MatiereController;
use App\Http\Controllers\Academic\NoteController;
use App\Http\Controllers\Academic\PeriodeController;
use App\Http\Controllers\Academic\TypeEvaluationController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Core\AnneeScolaireController;
use App\Http\Controllers\Core\ClasseController;
use App\Http\Controllers\Core\CycleController;
use App\Http\Controllers\Core\EtablissementController;
use App\Http\Controllers\Core\NiveauController;
use App\Http\Controllers\Core\SalleController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\Finance\FactureController;
use App\Http\Controllers\Finance\FraisController;
use App\Http\Controllers\People\AbsenceController;
use App\Http\Controllers\People\EleveController;
use App\Http\Controllers\People\EnseignantController;
use App\Http\Controllers\People\InscriptionController;
use App\Http\Controllers\People\ParentEleveController;
use Illuminate\Support\Facades\Route;

// ─── Public verification (no auth required) ──────────────────────────────────
Route::get('/verification/{code}', [BulletinController::class, 'verify'])->name('verification.public');

// ─── Auth ────────────────────────────────────────────────────────────────────
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('/login', [AuthenticatedSessionController::class, 'store'])->name('login.store');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');

    // ─── Dashboard ───────────────────────────────────────────────────────────
    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

    // ─── Élèves ──────────────────────────────────────────────────────────────
    Route::get('/eleves', [EleveController::class, 'index'])->name('eleves.index');
    Route::post('/eleves', [EleveController::class, 'store'])->name('eleves.store');
    Route::get('/eleves/{eleve}', [EleveController::class, 'show'])->name('eleves.show');
    Route::patch('/eleves/{eleve}', [EleveController::class, 'update'])->name('eleves.update');
    Route::delete('/eleves/{eleve}', [EleveController::class, 'destroy'])->name('eleves.destroy');
    Route::post('/eleves/{eleve}/photo', [EleveController::class, 'updatePhoto'])->name('eleves.photo');
    // Parents liaison
    Route::post('/eleves/{eleve}/parents', [EleveController::class, 'linkParent'])->name('eleves.parents.link');
    Route::delete('/eleves/{eleve}/parents/{parent}', [EleveController::class, 'unlinkParent'])->name('eleves.parents.unlink');
    // Inscriptions par élève
    Route::post('/eleves/{eleve}/inscriptions', [InscriptionController::class, 'store'])->name('eleves.inscriptions.store');
    Route::patch('/eleves/{eleve}/inscriptions/{inscription}', [InscriptionController::class, 'update'])->name('eleves.inscriptions.update');
    Route::post('/eleves/{eleve}/inscriptions/{inscription}/cancel', [InscriptionController::class, 'cancel'])->name('eleves.inscriptions.cancel');

    // ─── Évaluations & Notes ─────────────────────────────────────────────────
    Route::get('/evaluations', [EvaluationController::class, 'index'])->name('evaluations.index');
    Route::post('/evaluations', [EvaluationController::class, 'store'])->name('evaluations.store');
    Route::get('/evaluations/{evaluation}', [EvaluationController::class, 'show'])->name('evaluations.show');
    Route::patch('/evaluations/{evaluation}', [EvaluationController::class, 'update'])->name('evaluations.update');
    Route::delete('/evaluations/{evaluation}', [EvaluationController::class, 'destroy'])->name('evaluations.destroy');
    Route::post('/evaluations/{evaluation}/soumettre', [EvaluationController::class, 'submit'])->name('evaluations.submit');
    Route::post('/evaluations/{evaluation}/valider', [EvaluationController::class, 'approve'])->name('evaluations.approve');
    Route::post('/evaluations/{evaluation}/verrouiller', [EvaluationController::class, 'lock'])->name('evaluations.lock');
    Route::post('/evaluations/{evaluation}/notes', [NoteController::class, 'bulkSave'])->name('evaluations.notes.save');

    // ─── Bulletins ───────────────────────────────────────────────────────────
    Route::get('/bulletins', [BulletinController::class, 'index'])->name('bulletins.index');
    Route::post('/bulletins/generer', [BulletinController::class, 'generate'])->name('bulletins.generate');
    Route::post('/bulletins/generer-annuel', [BulletinController::class, 'generateAnnuel'])->name('bulletins.generate-annuel');
    Route::get('/bulletins/{bulletin}', [BulletinController::class, 'show'])->name('bulletins.show');
    Route::get('/bulletins/{bulletin}/pdf', [BulletinController::class, 'pdf'])->name('bulletins.pdf');
    Route::post('/bulletins/{bulletin}/valider', [BulletinController::class, 'validate'])->name('bulletins.validate');
    Route::post('/bulletins/{bulletin}/verrouiller', [BulletinController::class, 'lock'])->name('bulletins.lock');
    Route::post('/bulletins/{bulletin}/decision', [BulletinController::class, 'saveDecision'])->name('bulletins.decision');
    Route::patch('/bulletins/{bulletin}/appreciation', [BulletinController::class, 'saveAppreciation'])->name('bulletins.appreciation');

    // ─── Absences ────────────────────────────────────────────────────────────
    Route::get('/absences', [AbsenceController::class, 'index'])->name('absences.index');
    Route::post('/absences', [AbsenceController::class, 'store'])->name('absences.store');
    Route::patch('/absences/{absence}/justifier', [AbsenceController::class, 'justify'])->name('absences.justify');
    Route::delete('/absences/{absence}', [AbsenceController::class, 'destroy'])->name('absences.destroy');
    Route::get('/absences/eleves-par-classe', [AbsenceController::class, 'elevesParClasse'])->name('absences.eleves-par-classe');

    // ─── Enseignants ─────────────────────────────────────────────────────────
    Route::get('/enseignants', [EnseignantController::class, 'index'])->name('enseignants.index');
    Route::post('/enseignants', [EnseignantController::class, 'store'])->name('enseignants.store');
    Route::patch('/enseignants/{enseignant}', [EnseignantController::class, 'update'])->name('enseignants.update');
    Route::delete('/enseignants/{enseignant}', [EnseignantController::class, 'destroy'])->name('enseignants.destroy');

    // ─── Factures & Paiements ────────────────────────────────────────────────
    Route::get('/factures', [FactureController::class, 'index'])->name('factures.index');
    Route::post('/factures', [FactureController::class, 'store'])->name('factures.store');
    Route::get('/factures/{facture}', [FactureController::class, 'show'])->name('factures.show');
    Route::post('/factures/{facture}/emettre', [FactureController::class, 'emit'])->name('factures.emit');
    Route::post('/factures/{facture}/annuler', [FactureController::class, 'cancel'])->name('factures.cancel');
    Route::post('/factures/{facture}/paiements', [FactureController::class, 'storePaiement'])->name('factures.paiements.store');

    // ─── Parents / Tuteurs ───────────────────────────────────────────────────
    Route::get('/parents', [ParentEleveController::class, 'index'])->name('parents.index');
    Route::post('/parents', [ParentEleveController::class, 'store'])->name('parents.store');
    Route::patch('/parents/{parent}', [ParentEleveController::class, 'update'])->name('parents.update');
    Route::delete('/parents/{parent}', [ParentEleveController::class, 'destroy'])->name('parents.destroy');

    // ─── Core / Paramétrage ──────────────────────────────────────────────────
    Route::prefix('parametrage')->name('parametrage.')->group(function () {

        // Établissement
        Route::get('/etablissement', [EtablissementController::class, 'edit'])->name('etablissement.edit');
        Route::patch('/etablissement', [EtablissementController::class, 'update'])->name('etablissement.update');

        // Années scolaires
        Route::get('/annees-scolaires', [AnneeScolaireController::class, 'index'])->name('annees-scolaires.index');
        Route::post('/annees-scolaires', [AnneeScolaireController::class, 'store'])->name('annees-scolaires.store');
        Route::patch('/annees-scolaires/{anneeScolaire}', [AnneeScolaireController::class, 'update'])->name('annees-scolaires.update');
        Route::post('/annees-scolaires/{anneeScolaire}/activate', [AnneeScolaireController::class, 'activate'])->name('annees-scolaires.activate');
        Route::post('/annees-scolaires/{anneeScolaire}/cloture', [AnneeScolaireController::class, 'cloture'])->name('annees-scolaires.cloture');

        // Cycles
        Route::get('/cycles', [CycleController::class, 'index'])->name('cycles.index');
        Route::post('/cycles', [CycleController::class, 'store'])->name('cycles.store');
        Route::patch('/cycles/{cycle}', [CycleController::class, 'update'])->name('cycles.update');
        Route::delete('/cycles/{cycle}', [CycleController::class, 'destroy'])->name('cycles.destroy');

        // Niveaux
        Route::get('/niveaux', [NiveauController::class, 'index'])->name('niveaux.index');
        Route::post('/niveaux', [NiveauController::class, 'store'])->name('niveaux.store');
        Route::patch('/niveaux/{niveau}', [NiveauController::class, 'update'])->name('niveaux.update');
        Route::delete('/niveaux/{niveau}', [NiveauController::class, 'destroy'])->name('niveaux.destroy');

        // Classes
        Route::get('/classes', [ClasseController::class, 'index'])->name('classes.index');
        Route::post('/classes', [ClasseController::class, 'store'])->name('classes.store');
        Route::patch('/classes/{classe}', [ClasseController::class, 'update'])->name('classes.update');
        Route::delete('/classes/{classe}', [ClasseController::class, 'destroy'])->name('classes.destroy');

        // Salles
        Route::get('/salles', [SalleController::class, 'index'])->name('salles.index');
        Route::post('/salles', [SalleController::class, 'store'])->name('salles.store');
        Route::patch('/salles/{salle}', [SalleController::class, 'update'])->name('salles.update');
        Route::delete('/salles/{salle}', [SalleController::class, 'destroy'])->name('salles.destroy');

        // Matières
        Route::get('/matieres', [MatiereController::class, 'index'])->name('matieres.index');
        Route::post('/matieres', [MatiereController::class, 'store'])->name('matieres.store');
        Route::patch('/matieres/{matiere}', [MatiereController::class, 'update'])->name('matieres.update');
        Route::delete('/matieres/{matiere}', [MatiereController::class, 'destroy'])->name('matieres.destroy');
        Route::get('/matieres/{matiere}/coefficients', [MatiereController::class, 'coefficients'])->name('matieres.coefficients');
        Route::post('/matieres/{matiere}/coefficients', [MatiereController::class, 'storeCoefficient'])->name('matieres.coefficients.store');
        Route::delete('/matieres/{matiere}/coefficients/{coefficient}', [MatiereController::class, 'destroyCoefficient'])->name('matieres.coefficients.destroy');

        // Périodes
        Route::get('/periodes', [PeriodeController::class, 'index'])->name('periodes.index');
        Route::post('/periodes', [PeriodeController::class, 'store'])->name('periodes.store');
        Route::patch('/periodes/{periode}', [PeriodeController::class, 'update'])->name('periodes.update');
        Route::post('/periodes/{periode}/activate', [PeriodeController::class, 'activate'])->name('periodes.activate');
        Route::delete('/periodes/{periode}', [PeriodeController::class, 'destroy'])->name('periodes.destroy');

        // Types d'évaluation
        Route::get('/types-evaluation', [TypeEvaluationController::class, 'index'])->name('types-evaluation.index');
        Route::post('/types-evaluation', [TypeEvaluationController::class, 'store'])->name('types-evaluation.store');
        Route::patch('/types-evaluation/{typeEvaluation}', [TypeEvaluationController::class, 'update'])->name('types-evaluation.update');
        Route::delete('/types-evaluation/{typeEvaluation}', [TypeEvaluationController::class, 'destroy'])->name('types-evaluation.destroy');

        // Frais scolaires
        Route::get('/frais', [FraisController::class, 'index'])->name('frais.index');
        Route::post('/frais', [FraisController::class, 'store'])->name('frais.store');
        Route::patch('/frais/{frais}', [FraisController::class, 'update'])->name('frais.update');
        Route::delete('/frais/{frais}', [FraisController::class, 'destroy'])->name('frais.destroy');
    });
});
