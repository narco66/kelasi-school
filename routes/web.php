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
use App\Http\Controllers\Core\SettingsController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\Finance\CaisseController;
use App\Http\Controllers\Finance\FactureController;
use App\Http\Controllers\Finance\FraisController;
use App\Http\Controllers\Finance\TarificationController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\People\AbsenceController;
use App\Http\Controllers\People\IncidentDisciplinaireController;
use App\Http\Controllers\People\EleveController;
use App\Http\Controllers\People\EnseignantController;
use App\Http\Controllers\People\InscriptionController;
use App\Http\Controllers\People\ParentEleveController;
use App\Http\Controllers\Portail\PortailEleveController;
use App\Http\Controllers\Portail\PortailEnseignantController;
use App\Http\Controllers\Portail\PortailParentController;
use App\Http\Controllers\Documents\AttestationEmploiController;
use App\Http\Controllers\Documents\AttestationInscriptionController;
use App\Http\Controllers\Documents\BilletController;
use App\Http\Controllers\Documents\DocumentDashboardController;
use App\Http\Controllers\Documents\DocumentVerificationController;
use App\Domains\Documents\Models\Document;
use App\Http\Controllers\RapportController;
use App\Http\Controllers\Timetable\CreneauController;
use App\Http\Controllers\Timetable\EdtController;
use Illuminate\Support\Facades\Route;

// ─── Public verification (no auth required) ──────────────────────────────────
Route::get('/verification/{code}', [BulletinController::class, 'verify'])->name('verification.public');
Route::get('/verify/doc/{uid}', DocumentVerificationController::class)->name('documents.verify.public');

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
    Route::post('/eleves/{eleve}/creer-compte', [EleveController::class, 'createAccount'])->name('eleves.creer-compte');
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

    // ─── Emplois du temps ────────────────────────────────────────────────────
    Route::get('/edt', [EdtController::class, 'index'])->name('edt.index');
    Route::get('/edt/pdf', [EdtController::class, 'pdf'])->name('edt.pdf');
    Route::get('/edt/creneaux-libres', [EdtController::class, 'creneauxLibres'])->name('edt.creneaux-libres');
    Route::post('/edt/seances', [EdtController::class, 'storeSeance'])->name('edt.seances.store');
    Route::post('/edt/publier', [EdtController::class, 'publish'])->name('edt.publish');
    Route::post('/edt/revert', [EdtController::class, 'revert'])->name('edt.revert');
    Route::post('/edt/dupliquer', [EdtController::class, 'duplicate'])->name('edt.duplicate');
    Route::patch('/edt/seances/{seance}', [EdtController::class, 'updateSeance'])->name('edt.seances.update');
    Route::delete('/edt/seances/{seance}', [EdtController::class, 'destroySeance'])->name('edt.seances.destroy');

    // ─── Absences ────────────────────────────────────────────────────────────
    Route::get('/absences', [AbsenceController::class, 'index'])->name('absences.index');
    Route::post('/absences', [AbsenceController::class, 'store'])->name('absences.store');
    Route::patch('/absences/{absence}/justifier', [AbsenceController::class, 'justify'])->name('absences.justify');
    Route::delete('/absences/{absence}', [AbsenceController::class, 'destroy'])->name('absences.destroy');
    Route::get('/absences/eleves-par-classe', [AbsenceController::class, 'elevesParClasse'])->name('absences.eleves-par-classe');

    // ─── Incidents disciplinaires ────────────────────────────────────────────
    Route::get('/incidents/eleves-par-classe', [IncidentDisciplinaireController::class, 'elevesParClasse'])->name('incidents.eleves-par-classe');
    Route::get('/incidents', [IncidentDisciplinaireController::class, 'index'])->name('incidents.index');
    Route::post('/incidents', [IncidentDisciplinaireController::class, 'store'])->name('incidents.store');
    Route::patch('/incidents/{incident}', [IncidentDisciplinaireController::class, 'update'])->name('incidents.update');
    Route::delete('/incidents/{incident}', [IncidentDisciplinaireController::class, 'destroy'])->name('incidents.destroy');

    // ─── Enseignants ─────────────────────────────────────────────────────────
    Route::get('/enseignants', [EnseignantController::class, 'index'])->name('enseignants.index');
    Route::post('/enseignants', [EnseignantController::class, 'store'])->name('enseignants.store');
    Route::patch('/enseignants/{enseignant}', [EnseignantController::class, 'update'])->name('enseignants.update');
    Route::delete('/enseignants/{enseignant}', [EnseignantController::class, 'destroy'])->name('enseignants.destroy');
    // Affectations enseignant ↔ classe/matière
    Route::post('/enseignants/{enseignant}/affectations', [EnseignantController::class, 'storeAffectation'])->name('enseignants.affectations.store');
    Route::delete('/enseignants/{enseignant}/affectations/{affectation}', [EnseignantController::class, 'destroyAffectation'])->name('enseignants.affectations.destroy');

    // ─── Factures & Paiements ────────────────────────────────────────────────
    Route::get('/factures', [FactureController::class, 'index'])->name('factures.index');
    Route::post('/factures', [FactureController::class, 'store'])->name('factures.store');
    Route::post('/factures/generer-lot', [FactureController::class, 'generateBulk'])->name('factures.generate-bulk');
    Route::get('/factures/{facture}', [FactureController::class, 'show'])->name('factures.show');
    Route::get('/factures/{facture}/pdf', [FactureController::class, 'pdf'])->name('factures.pdf');
    Route::post('/factures/{facture}/emettre', [FactureController::class, 'emit'])->name('factures.emit');
    Route::post('/factures/{facture}/annuler', [FactureController::class, 'cancel'])->name('factures.cancel');
    Route::post('/factures/{facture}/paiements', [FactureController::class, 'storePaiement'])->name('factures.paiements.store');
    Route::post('/factures/{facture}/paiements/{paiement}/annuler', [FactureController::class, 'cancelPaiement'])->name('factures.paiements.annuler');
    // Reçu PDF (standalone)
    Route::get('/paiements/{paiement}/recu', [FactureController::class, 'recuPdf'])->name('paiements.recu');

    // ─── Caisse ──────────────────────────────────────────────────────────────
    Route::get('/caisse', [CaisseController::class, 'index'])->name('caisse.index');
    Route::post('/caisse/ouvrir', [CaisseController::class, 'ouvrir'])->name('caisse.ouvrir');
    Route::post('/caisse/{caisse}/fermer', [CaisseController::class, 'fermer'])->name('caisse.fermer');
    Route::get('/caisse/{caisse}/rapport', [CaisseController::class, 'rapport'])->name('caisse.rapport');

    // ─── Portail Élève ────────────────────────────────────────────────────────
    Route::middleware('role:eleve')->prefix('portail/eleve')->name('portail.eleve.')->group(function () {
        Route::get('/',          [PortailEleveController::class, 'index'])    ->name('index');
        Route::get('/notes',     [PortailEleveController::class, 'notes'])    ->name('notes');
        Route::get('/edt',       [PortailEleveController::class, 'edt'])      ->name('edt');
        Route::get('/absences',  [PortailEleveController::class, 'absences']) ->name('absences');
        Route::get('/documents', [PortailEleveController::class, 'documents'])->name('documents');
    });

    // ─── Portail Parent ───────────────────────────────────────────────────────
    Route::middleware('role:parent')->prefix('portail/parent')->name('portail.parent.')->group(function () {
        Route::get('/',                         [PortailParentController::class, 'index'])    ->name('index');
        Route::get('/enfant/{eleve}/notes',     [PortailParentController::class, 'notes'])    ->name('enfant.notes');
        Route::get('/enfant/{eleve}/edt',       [PortailParentController::class, 'edt'])      ->name('enfant.edt');
        Route::get('/enfant/{eleve}/absences',  [PortailParentController::class, 'absences']) ->name('enfant.absences');
        Route::get('/enfant/{eleve}/documents', [PortailParentController::class, 'documents'])->name('enfant.documents');
    });

    // ─── Portail Enseignant ───────────────────────────────────────────────────
    Route::middleware('role:enseignant')->prefix('portail/enseignant')->name('portail.enseignant.')->group(function () {
        Route::get('/',                                   [PortailEnseignantController::class, 'index'])       ->name('index');
        Route::get('/edt',                                [PortailEnseignantController::class, 'edt'])         ->name('edt');
        Route::get('/classe/{classe}/eleves',             [PortailEnseignantController::class, 'eleves'])      ->name('classe.eleves');
        Route::get('/evaluation/{evaluation}/notes',      [PortailEnseignantController::class, 'saisieNotes']) ->name('evaluation.notes');
        Route::post('/evaluation/{evaluation}/notes',     [PortailEnseignantController::class, 'saveNotes'])   ->name('evaluation.notes.save');
        Route::post('/appreciation',                      [PortailEnseignantController::class, 'saveAppreciation'])->name('appreciation.save');
    });

    // ─── Notifications in-app ────────────────────────────────────────────────
    Route::get ('/notifications',                         [NotificationController::class, 'index'])      ->name('notifications.index');
    Route::post('/notifications/{notification}/read',     [NotificationController::class, 'markRead'])   ->name('notifications.read');
    Route::post('/notifications/read-all',                [NotificationController::class, 'markAllRead'])->name('notifications.read-all');

    // ─── Parents / Tuteurs ───────────────────────────────────────────────────
    Route::get('/parents', [ParentEleveController::class, 'index'])->name('parents.index');
    Route::post('/parents', [ParentEleveController::class, 'store'])->name('parents.store');
    Route::patch('/parents/{parent}', [ParentEleveController::class, 'update'])->name('parents.update');
    Route::delete('/parents/{parent}', [ParentEleveController::class, 'destroy'])->name('parents.destroy');
    Route::post('/parents/{parent}/creer-compte', [ParentEleveController::class, 'createAccount'])->name('parents.creer-compte');

    // ─── Core / Paramétrage ──────────────────────────────────────────────────
    Route::prefix('parametrage')->name('parametrage.')->group(function () {

        // Établissement
        Route::get('/etablissement', [EtablissementController::class, 'edit'])->name('etablissement.edit');
        Route::patch('/etablissement', [EtablissementController::class, 'update'])->name('etablissement.update');
        Route::get('/settings', [SettingsController::class, 'index'])->name('settings');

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

        // Tarifications des frais
        Route::get('/tarifications', [TarificationController::class, 'index'])->name('tarifications.index');
        Route::post('/tarifications', [TarificationController::class, 'store'])->name('tarifications.store');
        Route::patch('/tarifications/{tarification}', [TarificationController::class, 'update'])->name('tarifications.update');
        Route::delete('/tarifications/{tarification}', [TarificationController::class, 'destroy'])->name('tarifications.destroy');

        // Créneaux horaires (EDT)
        Route::get('/creneaux', [CreneauController::class, 'index'])->name('creneaux.index');
        Route::post('/creneaux', [CreneauController::class, 'store'])->name('creneaux.store');
        Route::patch('/creneaux/{creneau}', [CreneauController::class, 'update'])->name('creneaux.update');
        Route::delete('/creneaux/{creneau}', [CreneauController::class, 'destroy'])->name('creneaux.destroy');
    });

    // ─── Documents administratifs ─────────────────────────────────────────────
    Route::prefix('documents')->name('documents.')->group(function () {

        // Tableau de bord
        Route::get('/', DocumentDashboardController::class)->name('dashboard');

        // Billets de mouvement
        Route::prefix('billets')->name('billets.')->group(function () {
            Route::get('/eleves-par-classe', [BilletController::class, 'elevesParClasse'])->name('eleves-par-classe');
            Route::get('/', [BilletController::class, 'index'])->name('index');
            Route::post('/', [BilletController::class, 'store'])->name('store');
            Route::post('/{document}/valider', [BilletController::class, 'validate'])->name('validate');
            Route::post('/{document}/annuler', [BilletController::class, 'cancel'])->name('cancel');
            Route::get('/{document}/pdf', [BilletController::class, 'pdf'])->name('pdf');
        });

        // Attestations d'inscription
        Route::prefix('attestations-inscription')->name('attestations-inscription.')->group(function () {
            Route::get('/', [AttestationInscriptionController::class, 'index'])->name('index');
            Route::post('/', [AttestationInscriptionController::class, 'store'])->name('store');
            Route::post('/{document}/valider', [AttestationInscriptionController::class, 'validate'])->name('validate');
            Route::post('/{document}/annuler', [AttestationInscriptionController::class, 'cancel'])->name('cancel');
            Route::get('/{document}/pdf', [AttestationInscriptionController::class, 'pdf'])->name('pdf');
        });

        // Attestations d'emploi
        Route::prefix('attestations-emploi')->name('attestations-emploi.')->group(function () {
            Route::get('/', [AttestationEmploiController::class, 'index'])->name('index');
            Route::post('/', [AttestationEmploiController::class, 'store'])->name('store');
            Route::post('/{document}/valider', [AttestationEmploiController::class, 'validate'])->name('validate');
            Route::post('/{document}/annuler', [AttestationEmploiController::class, 'cancel'])->name('cancel');
            Route::get('/{document}/pdf', [AttestationEmploiController::class, 'pdf'])->name('pdf');
        });
    });

    // ─── Rapports & BI ───────────────────────────────────────────────────────
    Route::prefix('rapports')->name('rapports.')->group(function () {
        Route::get('/',                    [RapportController::class, 'index'])      ->name('index');
        Route::get('/export-excel',        [RapportController::class, 'exportExcel'])->name('export-excel');
        Route::get('/export-pdf',          [RapportController::class, 'exportPdf'])  ->name('export-pdf');
    });
});
