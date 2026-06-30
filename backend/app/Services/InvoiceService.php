<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Invoice;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Throwable;

class InvoiceService
{
    public function list(int $perPage = 15): LengthAwarePaginator
    {
        return Invoice::query()
            ->orderBy('created_at', 'desc')
            ->paginate($perPage);
    }

    /**
     * @throws Throwable
     */
    public function update(Invoice $invoice, array $data): Invoice
    {
        return DB::transaction(function () use ($invoice, $data) {
            $invoice->update($data);
            return $invoice->fresh();
        });
    }
}
