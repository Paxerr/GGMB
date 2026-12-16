<?php

namespace Database\Factories;

use App\Models\Apartment;
use App\Models\Floor;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Apartment>
 */
class ApartmentFactory extends Factory
{
    protected $model = Apartment::class;

    public function definition(): array
    {
        return [
            'FloorId' => Floor::factory(),
            'ApartmentNumber' => fake()->unique()->numerify('0###'),
            'Area' => fake()->randomFloat(1, 45, 130),
            'Status' => fake()->randomElement(['VACANT', 'OCCUPIED', 'SUSPENDED']),
            'Description' => fake()->sentence(),
            'IsDeleted' => false,
            'DeletedAt' => null,
        ];
    }

    public function occupied(): static
    {
        return $this->state(fn () => ['Status' => 'OCCUPIED']);
    }

    public function vacant(): static
    {
        return $this->state(fn () => ['Status' => 'VACANT']);
    }

    public function suspended(): static
    {
        return $this->state(fn () => ['Status' => 'SUSPENDED']);
    }
}
