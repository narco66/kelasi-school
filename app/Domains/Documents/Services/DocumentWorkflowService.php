<?php

namespace App\Domains\Documents\Services;

use App\Domains\Documents\Models\Document;
use App\Domains\Documents\Models\DocumentHistorique;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class DocumentWorkflowService
{
    // ── Transitions autorisées ─────────────────────────────────────────────────
    //   brouillon → soumis          (submit)
    //   soumis    → valide           (validate)
    //   soumis    → brouillon        (recall)
    //   valide    → imprime          (print — déclenché au téléchargement PDF)
    //   imprime   → archive          (archive)
    //   *         → annule           (cancel) sauf archive et annule

    public function submit(Document $document): void
    {
        $this->ensureStatut($document, 'brouillon', 'seul un brouillon peut être soumis');

        $document->update([
            'statut'          => 'soumis',
            'date_soumission' => now(),
        ]);
        $this->log($document, 'soumission');
    }

    public function recall(Document $document): void
    {
        $this->ensureStatut($document, 'soumis', 'seul un document soumis peut être rappelé');

        $document->update(['statut' => 'brouillon']);
        $this->log($document, 'creation', ['recall' => true]);
    }

    public function validate(Document $document): void
    {
        $this->ensureStatut($document, 'soumis', 'seul un document soumis peut être validé');

        $document->update([
            'statut'          => 'valide',
            'date_validation' => now(),
            'validated_by'    => Auth::id(),
        ]);
        $this->log($document, 'validation');
    }

    /**
     * Marque le document comme imprimé et retourne le chemin PDF.
     * Appelé au moment du téléchargement.
     */
    public function markPrinted(Document $document): void
    {
        // On peut imprimer un brouillon (aperçu) ou un valide
        if (!in_array($document->statut, ['valide', 'soumis', 'brouillon'])) {
            return; // déjà imprimé ou archivé : on ne re-marque pas
        }

        if ($document->statut === 'valide') {
            $document->update([
                'statut'          => 'imprime',
                'date_impression' => now(),
                'printed_by'      => Auth::id(),
            ]);
            $this->log($document, 'impression');
        } else {
            $this->log($document, 'consultation', ['apercu' => true]);
        }
    }

    public function archive(Document $document): void
    {
        $this->ensureStatut($document, 'imprime', 'seul un document imprimé peut être archivé');

        $document->update([
            'statut'          => 'archive',
            'date_archivage'  => now(),
        ]);
        $this->log($document, 'archivage');
    }

    public function cancel(Document $document, string $motif): void
    {
        if (in_array($document->statut, ['archive', 'annule'])) {
            throw ValidationException::withMessages([
                'statut' => 'Un document archivé ou déjà annulé ne peut pas être annulé.',
            ]);
        }

        $document->update([
            'statut'           => 'annule',
            'motif_annulation' => $motif,
            'annule_by'        => Auth::id(),
        ]);
        $this->log($document, 'annulation', ['motif' => $motif]);
    }

    // ── Helpers ───────────────────────────────────────────────────────────────

    private function ensureStatut(Document $document, string $expected, string $msg): void
    {
        if ($document->statut !== $expected) {
            throw ValidationException::withMessages(['statut' => ucfirst($msg) . '.']);
        }
    }

    private function log(Document $document, string $action, array $details = []): void
    {
        DocumentHistorique::create([
            'document_id' => $document->id,
            'action'      => $action,
            'details'     => empty($details) ? null : $details,
            'user_id'     => Auth::id(),
            'ip'          => request()?->ip(),
        ]);
    }
}
