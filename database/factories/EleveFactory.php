<?php

namespace Database\Factories;

use App\Domains\People\Models\Eleve;
use Illuminate\Database\Eloquent\Factories\Factory;

class EleveFactory extends Factory
{
    protected $model = Eleve::class;

    private static array $familles = [
        'Kasongo','Mbuyi','Mukeba','Muteba','Kabila','Kasumba','Mwamba',
        'Kalonda','Kitenge','Kabongo','Ilunga','Numbi','Tshimanga','Mutombo',
        'Mbala','Kanda','Kamwanga','Nzuzi','Buakasa','Tshilumba','Banza',
        'Yumba','Mupala','Kafuti','Lufuma','Kibinda','Kongolo','Nkutu',
        'Lubamba','Mpiana','Mutanda','Kanyinda','Kalenga','Kibwe','Musanga',
        'Balume','Kabuya','Kalonji','Lukusa','Masengo',
    ];

    public function definition(): array
    {
        $sexe = $this->faker->randomElement(['M', 'F']);

        return [
            'etablissement_id' => 1,
            'matricule'        => null,
            'nom'              => $this->faker->randomElement(self::$familles),
            'prenom'           => $sexe === 'M'
                ? $this->faker->firstNameMale()
                : $this->faker->firstNameFemale(),
            'sexe'             => $sexe,
            'date_naissance'   => $this->faker->dateTimeBetween('-18 years', '-6 years')->format('Y-m-d'),
            'lieu_naissance'   => $this->faker->randomElement(['Kinshasa', 'Lubumbashi', 'Goma', 'Mbuji-Mayi', 'Kananga']),
            'adresse'          => $this->faker->streetAddress() . ', Kinshasa',
            'statut'           => 'inscrit',
        ];
    }

    /** Bind to a specific établissement. */
    public function forEtablissement(int $etablissementId): static
    {
        return $this->state(['etablissement_id' => $etablissementId]);
    }

    /** Born within a year range suited to the classe level. */
    public function niveauAge(int $ageMin, int $ageMax): static
    {
        return $this->state([
            'date_naissance' => $this->faker
                ->dateTimeBetween("-{$ageMax} years", "-{$ageMin} years")
                ->format('Y-m-d'),
        ]);
    }
}
