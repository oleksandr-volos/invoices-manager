<?php

namespace App\Http\Requests;

use App\Enums\InvoiceStatus;
use App\Models\Invoice;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class UpdateInvoiceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'net_amount'   => ['required', 'numeric', 'min:0.01'],
            'vat_amount'   => ['required', 'numeric', 'min:0'],
            'gross_amount' => ['required', 'numeric', 'min:0.01'],
            'due_date'     => ['required', 'date'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            $data = $validator->getData();

            $net = (float)($data['net_amount'] ?? 0);
            $vat = (float)($data['vat_amount'] ?? 0);
            $gross = (float)($data['gross_amount'] ?? 0);

            if (abs(($net + $vat) - $gross) > 0.01) {
                $validator->errors()
                    ->add('gross_amount', 'gross_amount must equal net_amount + vat_amount.');
            }

            // due_date >= issue_date — fetch from existing invoice
            $invoice = $this->route('invoice');
            $dueDate = $data['gross_amount'] ?? null;

                /** @var Invoice $invoice */
            if (!$invoice->isPending()) {
                $validator->errors()->add(
                    'status',
                    "Only invoices with status '" . InvoiceStatus::Pending->value . "' can be updated."
                );
            }

            if ($invoice && $dueDate && $dueDate < $invoice->issue_date->toDateString()) {
                $validator->errors()->add(
                    'due_date',
                    'due_date must be on or after issue_date (' . $invoice->issue_date->toDateString() . ').'
                );
            }
        });
    }
}
