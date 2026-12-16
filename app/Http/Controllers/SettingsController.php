<?php

namespace App\Http\Controllers;

use App\Models\AppSetting;
use App\Models\Discount;
use App\Models\ExpenseCategory;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class SettingsController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $data = [
            'user' => $user,
        ];

        if ($user->isOwner()) {
            $data['discounts'] = Discount::withCount('orders')
                ->orderBy('discount_name')
                ->get();

            $data['expenseCategories'] = ExpenseCategory::withCount('expenses')
                ->orderBy('category_name')
                ->get();

            $data['businessSettings'] = AppSetting::allMap();
        }

        return view('settings.index', $data);
    }

    public function storeDiscount(Request $request): RedirectResponse
    {
        $validated = $request->validateWithBag('discount', [
            'discount_name' => ['required', 'string', 'max:100', 'unique:discounts,discount_name'],
            'discount_percentage' => ['required', 'numeric', 'min:0.01', 'max:100'],
        ]);

        Discount::create([
            'discount_name' => trim($validated['discount_name']),
            'discount_percentage' => $validated['discount_percentage'],
            'is_active' => true,
        ]);

        return redirect(route('settings.index') . '#discounts')
            ->with('status', 'discount-saved')
            ->with('message', 'Discount added successfully.');
    }

    public function updateDiscount(Request $request, Discount $discount): RedirectResponse
    {
        $validated = $request->validateWithBag('discount', [
            'discount_name' => [
                'required',
                'string',
                'max:100',
                Rule::unique('discounts', 'discount_name')->ignore($discount->discount_id, 'discount_id'),
            ],
            'discount_percentage' => ['required', 'numeric', 'min:0.01', 'max:100'],
        ]);

        $discount->update([
            'discount_name' => trim($validated['discount_name']),
            'discount_percentage' => $validated['discount_percentage'],
        ]);

        return redirect(route('settings.index') . '#discounts')
            ->with('status', 'discount-saved')
            ->with('message', 'Discount updated successfully.');
    }

    public function toggleDiscountStatus(Discount $discount): RedirectResponse
    {
        $discount->is_active = !$discount->is_active;
        $discount->save();

        return redirect(route('settings.index') . '#discounts')
            ->with('status', 'discount-saved')
            ->with('message', 'Discount status updated.');
    }

    public function storeExpenseCategory(Request $request): RedirectResponse
    {
        $validated = $request->validateWithBag('category', [
            'category_name' => ['required', 'string', 'max:100', 'unique:expense_categories,category_name'],
            'description' => ['nullable', 'string', 'max:500'],
        ]);

        ExpenseCategory::create([
            'category_name' => trim($validated['category_name']),
            'description' => isset($validated['description']) ? trim($validated['description']) : null,
        ]);

        return redirect(route('settings.index') . '#expenses')
            ->with('status', 'expense-saved')
            ->with('message', 'Expense category added successfully.');
    }

    public function updateExpenseCategory(Request $request, ExpenseCategory $expenseCategory): RedirectResponse
    {
        $validated = $request->validateWithBag('category', [
            'category_name' => [
                'required',
                'string',
                'max:100',
                Rule::unique('expense_categories', 'category_name')
                    ->ignore($expenseCategory->expense_category_id, 'expense_category_id'),
            ],
            'description' => ['nullable', 'string', 'max:500'],
        ]);

        $expenseCategory->update([
            'category_name' => trim($validated['category_name']),
            'description' => isset($validated['description']) ? trim($validated['description']) : null,
        ]);

        return redirect(route('settings.index') . '#expenses')
            ->with('status', 'expense-saved')
            ->with('message', 'Expense category updated successfully.');
    }

    public function updateBusiness(Request $request): RedirectResponse
    {
        $validated = $request->validateWithBag('business', [
            'business_name' => ['required', 'string', 'max:150'],
            'business_phone' => ['nullable', 'string', 'max:30', 'regex:/^(?=.*\d)[0-9+\-\s()]{7,30}$/'],
            'business_address' => ['nullable', 'string', 'max:300'],
            'laundry_max_kg_per_load' => ['required', 'numeric', 'min:1', 'max:50'],
            'receipt_footer' => ['nullable', 'string', 'max:300'],
        ], [
            'business_phone.regex' => 'Contact number must be 7 to 30 characters and contain only digits or +, -, spaces, and parentheses.',
        ]);

        AppSetting::setMany([
            'business_name' => trim($validated['business_name']),
            'business_phone' => trim((string) ($validated['business_phone'] ?? '')),
            'business_address' => trim((string) ($validated['business_address'] ?? '')),
            'laundry_max_kg_per_load' => (string) $validated['laundry_max_kg_per_load'],
            'receipt_footer' => trim((string) ($validated['receipt_footer'] ?? '')),
        ]);

        return redirect(route('settings.index') . '#business')
            ->with('status', 'business-saved')
            ->with('message', 'Store and system settings updated.');
    }
}
