<?php

namespace Database\Seeders;

use App\Models\Invoice;
use Illuminate\Database\Seeder;

class InvoiceSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        if (Invoice::query()->exists()) {
            return;
        }

        Invoice::factory(50)->create();

        // Ensure a few pending ones are always present for demo
        Invoice::factory(5)->pending()->create();
    }
}
