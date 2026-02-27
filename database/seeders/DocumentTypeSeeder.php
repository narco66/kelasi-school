<?php

namespace Database\Seeders;

use App\Domains\Core\Models\Etablissement;
use App\Domains\Documents\Models\ModeleDocument;
use App\Domains\Documents\Models\SequenceNumerotation;
use App\Domains\Documents\Models\SignataireParam;
use App\Domains\Documents\Models\TypeDocument;
use App\Domains\Core\Models\AnneeScolaire;
use Illuminate\Database\Seeder;

class DocumentTypeSeeder extends Seeder
{
    public function run(): void
    {
        $etablissements = Etablissement::all();

        foreach ($etablissements as $etab) {
            $anneeActive = AnneeScolaire::where('etablissement_id', $etab->id)
                ->where('statut', 'active')
                ->first();

            // ── Types de documents ─────────────────────────────────────────────
            $types = [
                [
                    'code'    => 'BS',
                    'libelle' => 'Billet de sortie / entrée',
                    'cible'   => 'eleve',
                    'couleur' => '#f59e0b',
                    'prefixe' => 'BS',
                ],
                [
                    'code'    => 'AI',
                    'libelle' => "Attestation d'inscription / Certificat de scolarité",
                    'cible'   => 'eleve',
                    'couleur' => '#3b82f6',
                    'prefixe' => 'AI',
                ],
                [
                    'code'    => 'AE',
                    'libelle' => "Attestation d'emploi / Certificat de travail",
                    'cible'   => 'enseignant',
                    'couleur' => '#10b981',
                    'prefixe' => 'AE',
                ],
                [
                    'code'    => 'CV',
                    'libelle' => 'Convocation',
                    'cible'   => 'autre',
                    'couleur' => '#8b5cf6',
                    'prefixe' => 'CV',
                ],
                [
                    'code'    => 'NS',
                    'libelle' => 'Note de service',
                    'cible'   => 'autre',
                    'couleur' => '#6b7280',
                    'prefixe' => 'NS',
                ],
            ];

            foreach ($types as $t) {
                $typeDoc = TypeDocument::firstOrCreate(
                    ['etablissement_id' => $etab->id, 'code' => $t['code']],
                    [
                        'libelle'          => $t['libelle'],
                        'cible'            => $t['cible'],
                        'workflow_actif'   => true,
                        'qr_verification'  => in_array($t['code'], ['BS', 'AI', 'AE']),
                        'couleur'          => $t['couleur'],
                        'actif'            => true,
                    ]
                );

                // Modèle PDF par défaut
                $templateMap = [
                    'BS' => 'pdf.documents.billet',
                    'AI' => 'pdf.documents.attestation_inscription',
                    'AE' => 'pdf.documents.attestation_emploi',
                ];

                if (isset($templateMap[$t['code']])) {
                    ModeleDocument::firstOrCreate(
                        ['type_document_id' => $typeDoc->id, 'version' => 'v1'],
                        [
                            'template_path'  => $templateMap[$t['code']],
                            'actif'          => true,
                            'description'    => 'Template par défaut v1',
                            'date_activation' => now()->toDateString(),
                        ]
                    );
                }

                // Séquence de numérotation
                SequenceNumerotation::firstOrCreate(
                    [
                        'etablissement_id'  => $etab->id,
                        'type_document_id'  => $typeDoc->id,
                        'annee_scolaire_id' => $anneeActive?->id,
                    ],
                    [
                        'prefixe' => $t['prefixe'],
                        'format'  => 'PREFIX-YYYY-######',
                        'compteur'=> 0,
                        'actif'   => true,
                    ]
                );
            }

            // ── Signataire par défaut depuis l'établissement ───────────────────
            if ($etab->signataire_direction) {
                SignataireParam::firstOrCreate(
                    ['etablissement_id' => $etab->id, 'code' => 'DIRECTEUR'],
                    [
                        'nom_affiche'      => $etab->signataire_direction,
                        'fonction_affichee'=> $etab->signataire_titre ?? 'Directeur',
                        'actif'            => true,
                    ]
                );
            }
        }

        $this->command?->info('Types de documents, modèles et séquences créés.');
    }
}
