<?php

namespace App\Http\Controllers\Documents;

use App\Domains\Documents\Models\Document;
use App\Domains\Documents\Services\DocumentSecurityService;
use App\Http\Controllers\Controller;
use Inertia\Inertia;
use Inertia\Response;

class DocumentVerificationController extends Controller
{
    public function __construct(
        private readonly DocumentSecurityService $security,
    ) {}

    /**
     * Page publique de vérification d'authenticité d'un document.
     * Accessible sans authentification.
     */
    public function __invoke(string $uid): Response
    {
        $document = Document::with(['typeDocument:id,code,libelle', 'billetMouvement.eleve', 'attestationInscription.eleve', 'attestationEmploi.enseignant'])
            ->where('uid_verification', $uid)
            ->first();

        if (!$document) {
            return Inertia::render('Documents/VerificationPublique', [
                'result'  => 'not_found',
                'message' => 'Aucun document trouvé avec cet identifiant.',
            ]);
        }

        $authentique = $this->security->verify($document);

        // Résumé minimal (sans données personnelles sensibles)
        $resume = [
            'numero'    => $document->numero,
            'type'      => $document->typeDocument?->libelle,
            'statut'    => $document->statut,
            'date'      => $document->created_at?->format('d/m/Y'),
            'annule'    => $document->statut === 'annule',
        ];

        return Inertia::render('Documents/VerificationPublique', [
            'result'      => $authentique ? 'authentique' : 'invalide',
            'authentique' => $authentique,
            'resume'      => $resume,
            'message'     => $authentique
                ? 'Ce document est authentique et délivré par l\'établissement.'
                : 'La signature de ce document est invalide. Il peut avoir été falsifié.',
        ]);
    }
}
