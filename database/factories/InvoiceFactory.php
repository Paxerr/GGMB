<?php

namespace Database\Factories;

use App\Models\Apartment;
use App\Models\Invoice;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Invoice>
 */
class InvoiceFactory extends Factory
{
    protected $model = Invoice::class;

    public function definition(): array
    {
        $status = fake()->randomElement(['UNPAID', 'PAID', 'OVERDUE', 'RECONCILING', 'CANCELLED']);
        $isPaid = $status === 'PAID';
        $isReconciling = $status === 'RECONCILING';

        return [
            'ApartmentId' => Apartment::factory(),
            'BillingPeriod' => now()->format('m/Y'),
            'TotalAmount' => fake()->numberBetween(800000, 1500000),
            'DueDate' => $status === 'OVERDUE'
                ? now()->subDays(10)->toDateString()
                : now()->addDays(10)->toDateString(),
            'Status' => $status,
            'PaymentType' => $isPaid
                ? fake()->randomElement(['CASH', 'TRANSFER'])
                : ($isReconciling ? 'TRANSFER' : null),
            'PaidAt' => $isPaid ? now()->subDays(1) : null,
            'CreatedByUserId' => User::factory()->manager(),
        ];
    }

    public function unpaid(): static
    {
        return $this->state(fn () => [
            'Status' => 'UNPAID',
            'DueDate' => now()->addDays(10)->toDateString(),
            'PaymentType' => null,
            'PaidAt' => null,
        ]);
    }

    public function paid(string $paymentType = 'TRANSFER'): static
    {
        return $this->state(fn () => [
            'Status' => 'PAID',
            'PaymentType' => $paymentType,
            'PaidAt' => now()->subDays(1),
        ]);
    }

    public function overdue(): static
    {
        return $this->state(fn () => [
            'Status' => 'OVERDUE',
            'DueDate' => now()->subDays(10)->toDateString(),
            'PaymentType' => null,
            'PaidAt' => null,
        ]);
    }

    public function reconciling(): static
    {
        return $this->state(fn () => [
            'Status' => 'RECONCILING',
            'PaymentType' => 'TRANSFER',
            'PaidAt' => null,
        ]);
    }

    public function cancelled(): static
    {
        return $this->state(fn () => [
            'Status' => 'CANCELLED',
            'PaymentType' => null,
            'PaidAt' => null,
        ]);
    }
}
