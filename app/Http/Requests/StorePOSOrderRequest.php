<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StorePosOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user
            && $user->isActive()
            && ($user->isOwner() || $user->isCashier() || $user->isStaff());
    }

    public function rules(): array
    {
        return [
            'token' => ['required', 'string', 'max:64'],
            'order_type' => ['nullable', Rule::in(['dine_in', 'take_out'])],
            'discount_id' => ['nullable', 'integer'],
            // pay_later saves a laundry-only order as unpaid (checked by the service).
            'payment_method' => ['required', Rule::in(['cash', 'gcash', 'pay_later'])],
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
            'expected_total' => ['required', 'numeric', 'decimal:0,2', 'min:0'],

            // Laundry details (checked by the service when the cart has laundry).
            'laundry' => ['nullable', 'array'],
            'laundry.service_mode' => ['nullable', Rule::in(['drop_off', 'self_service'])],
            'laundry.basket_tag' => ['nullable', 'string', 'regex:/^#?\d{1,6}$/'],
            'laundry.load_weight' => ['nullable', 'numeric', 'decimal:0,2', 'min:0.01', 'max:999.99'],
            'customer_name' => ['nullable', 'string', 'max:150'],
            'pickup_datetime' => ['nullable', 'date', 'after:now'],
            'laundry_instructions' => ['nullable', 'string', 'max:2000'],

            // Prices are never accepted from the browser.
            'items' => ['required', 'array', 'min:1', 'max:100'],
            'items.*.item_id' => ['required', 'integer'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:999'],
            'items.*.modifiers' => ['present', 'array', 'max:30'],
            'items.*.modifiers.*' => ['integer'],
            'items.*.note' => ['nullable', 'string', 'max:200'],
        ];
    }

    public function messages(): array
    {
        return [
            'items.required' => 'The cart is empty.',
            'payment_method.in' => 'Choose Cash, GCash or Pay Later.',
            'amount_received.required_if' => 'Enter the amount received.',
            'gcash_reference.required' => 'Enter the GCash 4-digit reference number.',
            'gcash_reference.digits' => 'The GCash reference number must be exactly 4 digits.',
            'gcash_confirmed.accepted_if' => 'Confirm that the GCash payment was received.',
            'pickup_datetime.after' => 'The pickup date and time must be in the future.',
            'laundry.basket_tag.regex' => 'The basket tag must be a number, such as #0001.',
            'laundry.load_weight.min' => 'Enter a load weight above 0 kg.',
        ];
    }
}
