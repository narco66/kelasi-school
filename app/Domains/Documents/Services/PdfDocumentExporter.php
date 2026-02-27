<?php

namespace App\Domains\Documents\Services;

use App\Domains\Documents\Models\Document;
use App\Domains\Documents\Models\SignataireParam;
use App\Domains\Core\Models\Etablissement;
use Barryvdh\DomPDF\Facade\Pdf;
use SimpleSoftwareIO\QrCode\Facades\QrCode;

class PdfDocumentExporter
{
    public function __construct(
        private readonly DocumentSecurityService $security,
        private readonly DocumentWorkflowService $workflow,
    ) {}

    /**
     * Génère un PDF et retourne la Response HTTP de téléchargement.
     */
    public function download(Document $document, bool $apercu = false): \Symfony\Component\HttpFoundation\Response
    {
        $document->loadMissing(['typeDocument', 'modeleDocument']);

        $template = $document->modeleDocument?->template_path
            ?? $this->defaultTemplate($document->typeDocument->code);

        $data = $this->buildData($document);

        $pdf = Pdf::loadView($template, $data)
            ->setPaper('A4', 'portrait');

        // Marquer comme imprimé si document validé
        if (!$apercu) {
            $this->workflow->markPrinted($document);
        }

        $filename = $this->filename($document);
        return $pdf->download($filename);
    }

    /**
     * Retourne le contenu brut du PDF (pour stockage).
     */
    public function render(Document $document): string
    {
        $document->loadMissing(['typeDocument', 'modeleDocument']);

        $template = $document->modeleDocument?->template_path
            ?? $this->defaultTemplate($document->typeDocument->code);

        return Pdf::loadView($template, $this->buildData($document))
            ->setPaper('A4', 'portrait')
            ->output();
    }

    // ── Helpers privés ────────────────────────────────────────────────────────

    private function buildData(Document $document): array
    {
        $etablissement = Etablissement::find($document->etablissement_id);

        // QR code SVG inline
        $qrSvg = null;
        if ($document->typeDocument->qr_verification) {
            $qrSvg = QrCode::format('svg')->size(100)->generate($this->security->verifyUrl($document));
        }

        // Logo en base64
        $logoBase64 = null;
        if ($etablissement?->logo_path && file_exists(storage_path('app/public/' . $etablissement->logo_path))) {
            $logoBase64 = 'data:image/' . pathinfo($etablissement->logo_path, PATHINFO_EXTENSION)
                . ';base64,' . base64_encode(file_get_contents(storage_path('app/public/' . $etablissement->logo_path)));
        }

        // Signataire principal
        $signataire = SignataireParam::where('etablissement_id', $document->etablissement_id)
            ->where('actif', true)
            ->first();

        return [
            'document'      => $document,
            'etablissement' => $etablissement,
            'logoBase64'    => $logoBase64,
            'qrSvg'         => $qrSvg,
            'signataire'    => $signataire,
            'verifyUrl'     => $this->security->verifyUrl($document),
            'imprimeLe'     => now()->format('d/m/Y à H:i'),
        ];
    }

    private function defaultTemplate(string $typeCode): string
    {
        return match ($typeCode) {
            'BS'  => 'pdf.documents.billet',
            'AI'  => 'pdf.documents.attestation_inscription',
            'AE'  => 'pdf.documents.attestation_emploi',
            default => 'pdf.documents.generique',
        };
    }

    private function filename(Document $document): string
    {
        $numero = str_replace('/', '-', $document->numero);
        return strtolower($document->typeDocument->code) . '_' . $numero . '.pdf';
    }
}
