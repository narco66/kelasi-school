<?php

namespace App\Exports;

use App\Domains\Finance\Models\Paiement;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

class PaiementsExport implements FromQuery, WithHeadings, WithMapping
{
    public function __construct(
        private readonly int $anneeId,
        private readonly int $etablissementId,
    ) {}

    public function query()
    {
        return Paiement::where('statut', 'valide')
            ->whereHas('facture', fn ($q) => $q->where('annee_scolaire_id', $this->anneeId)
                ->whereHas('eleve', fn ($q2) => $q2->where('etablissement_id', $this->etablissementId))
            )
            ->with(['facture.eleve'])
            ->orderByDesc('date_paiement');
    }

    public function headings(): array
    {
        return ['N° reçu', 'Date', 'Élève', 'Mode', 'Montant', 'Référence externe'];
    }

    public function map($paiement): array
    {
        $modes = [
            'cash'         => 'Espèces',
            'mobile_money' => 'Mobile Money',
            'carte'        => 'Carte bancaire',
            'virement'     => 'Virement',
            'cheque'       => 'Chèque',
        ];

        return [
            $paiement->numero_recu ?? '',
            $paiement->date_paiement?->format('d/m/Y') ?? '',
            trim(($paiement->facture?->eleve?->prenom ?? '') . ' ' . ($paiement->facture?->eleve?->nom ?? '')),
            $modes[$paiement->mode] ?? $paiement->mode,
            $paiement->montant ?? 0,
            $paiement->reference_externe ?? '',
        ];
    }
}
