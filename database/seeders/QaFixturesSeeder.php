<?php

namespace Database\Seeders;

use App\Domains\Core\Models\AnneeScolaire;
use App\Domains\Finance\Models\Facture;
use App\Domains\Finance\Models\Paiement;
use App\Domains\People\Models\Eleve;
use App\Domains\People\Models\Inscription;
use App\Models\User;
use Illuminate\Database\Seeder;

class QaFixturesSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(DemoDataSeeder::class);

        $annee = AnneeScolaire::query()->where('statut', 'active')->firstOrFail();
        $eleve = Eleve::query()->where('etablissement_id', $annee->etablissement_id)->firstOrFail();
        $inscription = Inscription::query()
            ->where('eleve_id', $eleve->id)
            ->where('annee_scolaire_id', $annee->id)
            ->firstOrFail();
        $user = User::query()->where('etablissement_id', $annee->etablissement_id)->firstOrFail();

        $factureRetard = Facture::query()->updateOrCreate(
            ['reference' => 'FAC-QA-RETARD-001'],
            [
                'eleve_id' => $eleve->id,
                'inscription_id' => $inscription->id,
                'annee_scolaire_id' => $annee->id,
                'date_emission' => now()->subDays(45)->toDateString(),
                'date_echeance' => now()->subDays(30)->toDateString(),
                'montant_total' => 80000,
                'montant_remise' => 0,
                'montant_du' => 80000,
                'montant_paye' => 0,
                'statut' => 'emise',
                'notes' => 'Fixture QA: impayé en retard',
                'user_id' => $user->id,
            ]
        );

        $factureAnnulation = Facture::query()->updateOrCreate(
            ['reference' => 'FAC-QA-ANNULPAY-001'],
            [
                'eleve_id' => $eleve->id,
                'inscription_id' => $inscription->id,
                'annee_scolaire_id' => $annee->id,
                'date_emission' => now()->subDays(20)->toDateString(),
                'date_echeance' => now()->subDays(5)->toDateString(),
                'montant_total' => 70000,
                'montant_remise' => 0,
                'montant_du' => 70000,
                'montant_paye' => 0,
                'statut' => 'emise',
                'notes' => 'Fixture QA: paiement annulé (historisé)',
                'user_id' => $user->id,
            ]
        );

        Paiement::query()->updateOrCreate(
            ['numero_recu' => 'RC-QA-ANNUL-0001'],
            [
                'facture_id' => $factureAnnulation->id,
                'date_paiement' => now()->subDays(3)->toDateString(),
                'montant' => 30000,
                'mode' => 'cash',
                'reference_externe' => null,
                'statut' => 'annule',
                'notes' => 'Fixture QA: annulation de paiement (pour contrôle audit)',
                'user_encaisseur_id' => $user->id,
            ]
        );

        $this->command?->info('QaFixturesSeeder: scénarios QA (retard / paiement annulé) prêts.');
    }
}
