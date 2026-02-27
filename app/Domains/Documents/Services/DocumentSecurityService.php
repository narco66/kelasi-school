<?php

namespace App\Domains\Documents\Services;

use App\Domains\Documents\Models\Document;
use Illuminate\Support\Str;

class DocumentSecurityService
{
    /**
     * Génère un UUID v4 unique pour le document.
     */
    public function generateUid(): string
    {
        return (string) Str::uuid();
    }

    /**
     * Calcule le HMAC-SHA256 du document.
     * Payload : uid|numero|type_code
     */
    public function generateHmac(string $uid, string $numero, string $typeCode): string
    {
        $payload = implode('|', [$uid, $numero, $typeCode]);
        return hash_hmac('sha256', $payload, $this->signingKey());
    }

    /**
     * Vérifie l'intégrité d'un document.
     */
    public function verify(Document $document): bool
    {
        $expected = $this->generateHmac(
            $document->uid_verification,
            $document->numero,
            $document->typeDocument->code ?? ''
        );
        return hash_equals($expected, $document->signature_hmac);
    }

    /**
     * Génère l'URL de vérification publique.
     */
    public function verifyUrl(Document $document): string
    {
        return route('documents.verify.public', ['uid' => $document->uid_verification]);
    }

    /**
     * Prépare le payload QR : uid + token court pour affichage.
     */
    public function qrPayload(Document $document): string
    {
        return $this->verifyUrl($document);
    }

    // ── Private ───────────────────────────────────────────────────────────────

    private function signingKey(): string
    {
        // Utilise APP_KEY + suffixe fixe pour signer les documents
        return config('app.key') . '::kelasi::documents';
    }
}
