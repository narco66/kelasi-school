<?php

namespace Database\Factories;

use App\Domains\People\Models\ParentEleve;
use Illuminate\Database\Eloquent\Factories\Factory;

class ParentEleveFactory extends Factory
{
    protected $model = ParentEleve::class;

    private static array $professions = [
        'Enseignant(e)','Médecin','Infirmier(e)','Commerçant(e)','Ingénieur(e)',
        'Comptable','Juriste','Fonctionnaire','Chauffeur','Technicien(ne)',
        'Agriculteur/Agricultrice','Entrepreneur(e)','Pharmacien(ne)','Journaliste',
        'Militaire','Policier/Policière','Pasteur/Pasteure','Mécanicien(ne)',
    ];

    public function definition(): array
    {
        $sexe = $this->faker->randomElement(['M', 'F']);

        return [
            'etablissement_id' => 1,
            'nom'              => $this->faker->lastName(),
            'prenom'           => $sexe === 'M'
                ? $this->faker->firstNameMale()
                : $this->faker->firstNameFemale(),
            'telephone'        => '+243 8' . rand(1, 9) . ' ' . rand(100, 999) . ' ' . rand(1000, 9999),
            'telephone2'       => null,
            'email'            => $this->faker->unique()->safeEmail(),
            'adresse'          => $this->faker->streetAddress() . ', Kinshasa',
            'profession'       => $this->faker->randomElement(self::$professions),
        ];
    }

    public function forEtablissement(int $etablissementId): static
    {
        return $this->state(['etablissement_id' => $etablissementId]);
    }
}
