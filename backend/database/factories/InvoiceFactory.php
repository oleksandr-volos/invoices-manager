<?php

namespace Database\Factories;

use App\Models\Invoice;
use App\Enums\InvoiceStatus;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Invoice>
 */
class InvoiceFactory extends Factory
{
    protected $model = Invoice::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $net = $this->faker->randomFloat(2, 100, 50000);
        $vat = round($net * 0.2, 2);
        $gross = round($net + $vat, 2);

        $issueDate = $this->faker->dateTimeBetween('-3 months');
        $dueDate = $this->faker->dateTimeBetween($issueDate, '+2 months');

        return [
            'number' => 'INV-' . strtoupper($this->faker->unique()->bothify('####??')),
            'supplier_name' => $this->faker->company(),
            'supplier_tax_id' => $this->faker->numerify('##########'),
            'net_amount' => $net,
            'vat_amount' => $vat,
            'gross_amount' => $gross,
            'currency' => $this->faker->randomElement(['UAH', 'USD', 'EUR']),
            'status' => $this->faker->randomElement([
                InvoiceStatus::Pending->value,
                InvoiceStatus::Approved->value,
                InvoiceStatus::Rejected->value,
            ]),
            'issue_date' => $issueDate->format('Y-m-d'),
            'due_date' => $dueDate->format('Y-m-d'),
        ];
    }

    public function pending(): static
    {
        return $this->state(fn() => ['status' => InvoiceStatus::Pending->value]);
    }

    public function approved(): static
    {
        return $this->state(fn() => ['status' => InvoiceStatus::Approved->value]);
    }
}
