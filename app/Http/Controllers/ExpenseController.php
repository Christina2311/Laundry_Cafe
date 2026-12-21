<?php

namespace App\Http\Controllers;

use App\Models\Expense;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ExpenseController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        abort_unless(
            $request->user()?->isOwner() && $request->user()?->isActive(),
            403
        );

        $validated = $request->validateWithBag('expense', [
            'expense_category_id' => ['required', 'integer', 'exists:expense_categories,expense_category_id'],
            'expense_description' => ['required', 'string', 'max:1000'],
            'amount' => ['required', 'numeric', 'decimal:0,2', 'min:0.01', 'max:9999999999.99'],
            'expense_date' => ['required', 'date'],
        ], [
            'expense_category_id.required' => 'Select an expense category.',
            'expense_description.required' => 'Enter a description for this expense.',
            'amount.min' => 'Amount must be greater than ₱0.00.',
        ]);

        Expense::create([
            'expense_category_id' => (int) $validated['expense_category_id'],
            'recorded_by' => $request->user()->id,
            'expense_description' => trim($validated['expense_description']),
            'amount' => $validated['amount'],
            'expense_date' => $validated['expense_date'],
        ]);

        return redirect(route('finance.index') . '#expenses-report')
            ->with('success', 'Operating expense recorded successfully.');
    }
}
