<?php

namespace App\Exports;

use App\Domains\Finance\Models\Facture;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithTitle;

class FacturesExport implements FromQuery, WithHeadings, WithMapping, WithTitle
{
    public function __construct(
        private readonly int $anneeId,
        private readonly int $etablissementId,
    ) {}

    public function query()
    {
        return Facture::where('annee_scolaire_id', $this->anneeId)
            ->whereNotIn('statut', ['annulee'])
            ->whereHas('eleve', fn ($q) => $q->where('etablissement_id', $this->etablissementId))
            ->with(['eleve', 'inscription.classe']);
    }

    public function headings(): array
    {
        return ['Référence', 'Élève', 'Classe', 'Montant dû', 'Montant payé', 'Solde', 'Statut', 'Échéance'];
    }

    public function map($facture): array
    {
        $solde = ($facture->montant_du ?? 0) - ($facture->montant_paye ?? 0);
        $statuts = [
            'brouillon' => 'Brouillon',
            'emise'     => 'Impayée',
            'partielle' => 'Partielle',
            'payee'     => 'Payée',
            'annulee'   => 'Annulée',
        ];

        return [
            $facture->reference ?? '',
            trim(($facture->eleve?->prenom ?? '') . ' ' . ($facture->eleve?->nom ?? '')),
            $facture->inscription?->classe?->libelle ?? '',
            $facture->montant_du ?? 0,
            $facture->montant_paye ?? 0,
            $solde,
            $statuts[$facture->statut] ?? $facture->statut,
            $facture->date_echeance?->format('d/m/Y') ?? '',
        ];
    }

    public function title(): string
    {
        return 'Factures';
    }
}
