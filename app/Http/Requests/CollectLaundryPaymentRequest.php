<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CollectLaundryPaymentRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user
            && $user->isActive()
            && ($user->isOwner() || $user->isCashier() || $user->isStaff());
    }

    /** Same payment rules as the Point of Sale cart. */
    public function rules(): array
    {
        return [
            'payment_method' => ['required', Rule::in(['cash', 'gcash'])],
            'amount_received' => [
                'nullable',
                'required_if:payment_method,cash',
                'numeric',
                'decimal:0,2',
                'min:0',
                'max:9999999999.99',
            ],
            'gcash_reference' => [
                'exclude_unless:payment_method,gcash',
                'required',
                'digits:4',
            ],
            'gcash_confirmed' => ['accepted_if:payment_method,gcash'],
        ];
    }

    public function messages(): array
    {
        return [
            'payment_method.in' => 'Choose Cash or GCash.',
            'amount_received.required_if' => 'Enter the amount received.',
            'gcash_reference.required' => 'Enter the GCash 4-digit reference number.',
            'gcash_reference.digits' => 'The GCash reference number must be exactly 4 digits.',
            'gcash_confirmed.accepted_if' => 'Confirm that the GCash payment was received.',
        ];
    }
}
