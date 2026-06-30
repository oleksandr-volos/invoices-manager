<?php

namespace App\Models;

use App\Enums\InvoiceStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

use function PHPUnit\Framework\exactly;

#[Fillable([
    'number',
    'supplier_name',
    'supplier_tax_id',
    'net_amount',
    'vat_amount',
    'gross_amount',
    'currency',
    'status',
    'issue_date',
    'due_date',
])]
class Invoice extends Model
{
    use HasFactory;

    protected function casts(): array
    {
        return [
            'net_amount'   => 'decimal:2',
            'vat_amount'   => 'decimal:2',
            'gross_amount' => 'decimal:2',
            'status'       => InvoiceStatus::class,
            'issue_date'   => 'date',
            'due_date'     => 'date',
        ];
    }

    public function isPending(): bool
    {
        return $this->status === InvoiceStatus::Pending;
    }
}
