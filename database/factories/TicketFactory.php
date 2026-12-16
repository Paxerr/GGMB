<?php

namespace Database\Factories;

use App\Models\Apartment;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Ticket>
 */
class TicketFactory extends Factory
{
    protected $model = Ticket::class;

    public function definition(): array
    {
        return [
            'CreatedByUserId' => User::factory()->resident(),
            'ApartmentId' => Apartment::factory(),
            'Subject' => fake()->sentence(5),
            'Description' => fake()->paragraph(),
            'Status' => 'WAITING',
            'Category' => fake()->randomElement(['ACCOUNT', 'VEHICLE', 'TECHNICAL', 'BILLING', 'COMPLAINT', 'OTHER']),
            'ResolvedAt' => null,
            'IsDeleted' => false,
            'DeletedAt' => null,
        ];
    }

    public function waiting(): static
    {
        return $this->state(fn () => ['Status' => 'WAITING', 'ResolvedAt' => null]);
    }

    public function assigned(): static
    {
        return $this->state(fn () => ['Status' => 'ASSIGNED', 'ResolvedAt' => null]);
    }

    public function processing(): static
    {
        return $this->state(fn () => ['Status' => 'PROCESSING', 'ResolvedAt' => null]);
    }

    public function resolved(): static
    {
        return $this->state(fn () => ['Status' => 'RESOLVED', 'ResolvedAt' => now()->subHours(6)]);
    }

    public function closed(): static
    {
        return $this->state(fn () => ['Status' => 'CLOSED', 'ResolvedAt' => now()->subDays(4)]);
    }

    public function cancelled(): static
    {
        return $this->state(fn () => ['Status' => 'CANCELLED', 'ResolvedAt' => null]);
    }
}
