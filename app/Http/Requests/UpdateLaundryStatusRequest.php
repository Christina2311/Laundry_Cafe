<?php

namespace App\Http\Requests;

use App\Services\LaundryOrderService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateLaundryStatusRequest extends FormRequest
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
            // The status the cashier saw. The service moves the order to the next step.
            'from' => ['required', 'string', Rule::in(array_keys(LaundryOrderService::STATUS_LABELS))],
        ];
    }
}
