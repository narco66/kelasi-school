<?php

namespace App\Exports;

use App\Domains\People\Models\Absence;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

class AbsencesExport implements FromQuery, WithHeadings, WithMapping
{
    public function __construct(
        private readonly int $anneeId,
        private readonly int $etablissementId,
    ) {}

    public function query()
    {
        return Absence::where('annee_scolaire_id', $this->anneeId)
            ->whereHas('eleve', fn ($q) => $q->where('etablissement_id', $this->etablissementId))
            ->with(['eleve', 'classe'])
            ->orderByDesc('date_absence');
    }

    public function headings(): array
    {
        return ['Date', 'Élève', 'Classe', 'Type', 'Justifiée', 'Motif'];
    }

    public function map($absence): array
    {
        return [
            $absence->date_absence?->format('d/m/Y') ?? '',
            trim(($absence->eleve?->prenom ?? '') . ' ' . ($absence->eleve?->nom ?? '')),
            $absence->classe?->libelle ?? '',
            $absence->type === 'retard' ? 'Retard' : 'Absence',
            $absence->justifiee ? 'Oui' : 'Non',
            $absence->motif ?? '',
        ];
    }
}
