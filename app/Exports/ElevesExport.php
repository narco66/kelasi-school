<?php

namespace App\Exports;

use App\Domains\People\Models\Inscription;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithTitle;

class ElevesExport implements FromQuery, WithHeadings, WithMapping, WithTitle
{
    public function __construct(
        private readonly int $anneeId,
        private readonly int $etablissementId,
    ) {}

    public function query()
    {
        return Inscription::where('annee_scolaire_id', $this->anneeId)
            ->where('statut', 'active')
            ->whereHas('eleve', fn ($q) => $q->where('etablissement_id', $this->etablissementId))
            ->with(['eleve', 'classe']);
    }

    public function headings(): array
    {
        return ['Matricule', 'Prénom', 'Nom', 'Sexe', 'Classe', 'Date inscription'];
    }

    public function map($inscription): array
    {
        return [
            $inscription->eleve?->matricule ?? '',
            $inscription->eleve?->prenom ?? '',
            $inscription->eleve?->nom ?? '',
            $inscription->eleve?->sexe ?? '',
            $inscription->classe?->libelle ?? '',
            $inscription->date_inscription?->format('d/m/Y') ?? '',
        ];
    }

    public function title(): string
    {
        return 'Élèves inscrits';
    }
}
