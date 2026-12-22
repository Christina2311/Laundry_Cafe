<?php

namespace App\Http\Controllers;

use App\Models\Expense;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ExpenseController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $this->authorizeOwner($request);

        Expense::create($this->validated($request) + ['recorded_by' => $request->user()->id]);

        return redirect(route('finance.index') . '#expenses-report')
            ->with('success', 'Operating expense recorded successfully.');
    }

    public function update(Request $request, Expense $expense): RedirectResponse
    {
        $this->authorizeOwner($request);

        $expense->update($this->validated($request));

        // Back to the same filters and page the Owner was on.
        return back()
            ->withFragment('expenses-report')
            ->with('success', 'Expense updated successfully.');
    }

    public function destroy(Request $request, Expense $expense): RedirectResponse
    {
        $this->authorizeOwner($request);

        $expense->delete();

        return back()
            ->withFragment('expenses-report')
            ->with('success', 'Expense deleted. The totals no longer include it.');
    }

    private function authorizeOwner(Request $request): void
    {
        abort_unless(
            $request->user()?->isOwner() && $request->user()?->isActive(),
            403
        );
    }

    /** @return array<string, mixed> The same rules for a new and an edited expense. */
    private function validated(Request $request): array
    {
        $validated = $request->validateWithBag('expense', [
            'expense_category_id' => ['required', 'integer', 'exists:expense_categories,expense_category_id'],
            'expense_description' => ['required', 'string', 'max:1000'],
            'amount' => ['required', 'numeric', 'decimal:0,2', 'min:0.01', 'max:9999999999.99'],
            'expense_date' => ['required', 'date', 'after_or_equal:2000-01-01', 'before:tomorrow'],
        ], [
            'expense_category_id.required' => 'Select an expense category.',
            'expense_description.required' => 'Enter a description for this expense.',
            'amount.min' => 'Amount must be greater than ₱0.00.',
            'expense_date.after_or_equal' => 'Check the year of the expense date.',
            'expense_date.before' => 'The expense date cannot be in the future.',
        ]);

        return [
            'expense_category_id' => (int) $validated['expense_category_id'],
            'expense_description' => trim($validated['expense_description']),
            'amount' => $validated['amount'],
            'expense_date' => $validated['expense_date'],
        ];
    }
}
