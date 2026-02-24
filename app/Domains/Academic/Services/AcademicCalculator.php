<?php

namespace App\Domains\Academic\Services;

use App\Domains\Academic\Models\CoefficientMatiere;
use App\Domains\Academic\Models\Evaluation;
use App\Domains\Academic\Models\Note;
use App\Domains\Core\Models\AnneeScolaire;
use App\Domains\Core\Models\Classe;
use App\Domains\People\Models\Eleve;
use Illuminate\Support\Collection;

class AcademicCalculator
{
    /**
     * Calcule la moyenne d'un élève pour une matière sur une période.
     * Formule: Σ(note_convertie_sur_20 × poids_type) / Σ(poids_type)
     */
    public function calculerMoyenneMatiere(
        Eleve $eleve,
        int $matiereId,
        int $periodeId
    ): ?float {
        $notes = Note::query()
            ->whereHas('evaluation', fn($q) => $q
                ->where('matiere_id', $matiereId)
                ->where('periode_id', $periodeId)
                ->where('statut', 'valide')
            )
            ->where('eleve_id', $eleve->id)
            ->with(['evaluation.typeEvaluation'])
            ->get();

        if ($notes->isEmpty()) {
            return null;
        }

        $sommePonderee = 0;
        $sommePoids = 0;

        foreach ($notes as $note) {
            if ($note->isAbsent()) {
                // ABS compte comme 0, EXC et NE excluent la note
                if ($note->code_absence === 'ABS') {
                    $poids = $note->evaluation->typeEvaluation->poids ?? 1;
                    $sommePonderee += 0;
                    $sommePoids += $poids;
                }
                continue;
            }

            $bareme = $note->evaluation->bareme;
            $valeurSur20 = $bareme > 0 ? ($note->valeur / $bareme) * 20 : 0;
            $poids = $note->evaluation->typeEvaluation->poids ?? 1;

            $sommePonderee += $valeurSur20 * $poids;
            $sommePoids += $poids;
        }

        if ($sommePoids === 0) {
            return null;
        }

        return round($sommePonderee / $sommePoids, 2);
    }

    /**
     * Calcule la moyenne générale d'un élève sur une période.
     * Formule: Σ(moyenne_matière × coefficient) / Σ(coefficients)
     */
    public function calculerMoyenneGenerale(
        Eleve $eleve,
        Classe $classe,
        int $periodeId,
        AnneeScolaire $annee
    ): ?float {
        // Récupérer les matières et coefficients pour ce niveau/classe
        $coefficients = CoefficientMatiere::query()
            ->where('annee_scolaire_id', $annee->id)
            ->where(function ($q) use ($classe) {
                $q->where('niveau_id', $classe->niveau_id)
                    ->orWhere('classe_id', $classe->id);
            })
            ->with('matiere')
            ->get();

        if ($coefficients->isEmpty()) {
            return null;
        }

        $sommePonderee = 0;
        $sommeCoeff = 0;

        foreach ($coefficients as $coeff) {
            $moyenneMatiere = $this->calculerMoyenneMatiere($eleve, $coeff->matiere_id, $periodeId);

            if ($moyenneMatiere === null) {
                continue;
            }

            $sommePonderee += $moyenneMatiere * $coeff->coefficient;
            $sommeCoeff += $coeff->coefficient;
        }

        if ($sommeCoeff === 0) {
            return null;
        }

        return round($sommePonderee / $sommeCoeff, 2);
    }

    /**
     * Calcule le classement de tous les élèves d'une classe pour une période.
     * Retourne un tableau [eleve_id => rang].
     */
    public function calculerClassement(
        Classe $classe,
        int $periodeId,
        AnneeScolaire $annee
    ): array {
        $inscriptions = $classe->inscriptions()->where('statut', 'active')->with('eleve')->get();

        $moyennes = [];
        foreach ($inscriptions as $inscription) {
            $moy = $this->calculerMoyenneGenerale($inscription->eleve, $classe, $periodeId, $annee);
            $moyennes[$inscription->eleve_id] = $moy ?? 0;
        }

        // Trier par moyenne décroissante
        arsort($moyennes);

        $classement = [];
        $rang = 1;
        $prevMoy = null;
        $prevRang = 1;

        foreach ($moyennes as $eleveId => $moy) {
            if ($prevMoy !== null && $moy < $prevMoy) {
                $prevRang = $rang;
            }
            $classement[$eleveId] = $prevRang;
            $prevMoy = $moy;
            $rang++;
        }

        return $classement;
    }

    /**
     * Calcule les statistiques de classe (min, max, moyenne).
     */
    public function calculerStatistiquesClasse(
        Classe $classe,
        int $periodeId,
        AnneeScolaire $annee
    ): array {
        $inscriptions = $classe->inscriptions()->where('statut', 'active')->with('eleve')->get();

        $moyennes = [];
        foreach ($inscriptions as $inscription) {
            $moy = $this->calculerMoyenneGenerale($inscription->eleve, $classe, $periodeId, $annee);
            if ($moy !== null) {
                $moyennes[] = $moy;
            }
        }

        if (empty($moyennes)) {
            return ['min' => null, 'max' => null, 'moyenne' => null, 'effectif' => 0];
        }

        return [
            'min'      => min($moyennes),
            'max'      => max($moyennes),
            'moyenne'  => round(array_sum($moyennes) / count($moyennes), 2),
            'effectif' => count($moyennes),
        ];
    }
}
