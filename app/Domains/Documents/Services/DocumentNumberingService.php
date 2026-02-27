<?php

namespace App\Domains\Documents\Services;

use App\Domains\Documents\Models\SequenceNumerotation;
use App\Domains\Documents\Models\TypeDocument;
use Illuminate\Support\Facades\DB;

class DocumentNumberingService
{
    /**
     * Génère le prochain numéro de document de façon transactionnelle.
     * Utilise SELECT ... FOR UPDATE pour éviter les collisions concurrentes.
     */
    public function next(TypeDocument $typeDocument, int $etablissementId, ?int $anneeId = null): string
    {
        return DB::transaction(function () use ($typeDocument, $etablissementId, $anneeId) {
            $seq = SequenceNumerotation::where('etablissement_id', $etablissementId)
                ->where('type_document_id', $typeDocument->id)
                ->where('actif', true)
                ->lockForUpdate()
                ->first();

            if (!$seq) {
                // Créer la séquence à la volée si inexistante
                $seq = SequenceNumerotation::create([
                    'etablissement_id'  => $etablissementId,
                    'type_document_id'  => $typeDocument->id,
                    'annee_scolaire_id' => $anneeId,
                    'prefixe'           => $typeDocument->code,
                    'format'            => 'PREFIX-YYYY-######',
                    'compteur'          => 0,
                    'actif'             => true,
                ]);
                // Re-lock après création
                $seq = SequenceNumerotation::where('id', $seq->id)->lockForUpdate()->first();
            }

            $nextVal = $seq->compteur + 1;
            $seq->update(['compteur' => $nextVal]);

            return $this->applyFormat($seq->format, $seq->prefixe, $nextVal);
        });
    }

    /**
     * Applique le format de numérotation.
     * PREFIX → code du type, YYYY → année courante, ###### → compteur paddé.
     */
    private function applyFormat(string $format, string $prefixe, int $compteur): string
    {
        $year = now()->year;
        $numero = str_replace('PREFIX', $prefixe, $format);
        $numero = str_replace('YYYY', $year, $numero);

        // Remplace les séquences de # par le compteur paddé à gauche
        $nb = substr_count($numero, '#');
        if ($nb > 0) {
            $padded = str_pad($compteur, $nb, '0', STR_PAD_LEFT);
            $numero = preg_replace('/#+/', $padded, $numero);
        }

        return $numero;
    }
}
