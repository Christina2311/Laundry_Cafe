<?php

namespace App\Http\Controllers;

use App\Models\ExpenseCategory;
use App\Models\Order;
use App\Services\FinanceService;
use App\Services\OrderActionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\ViewErrorBag;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class FinanceController extends Controller
{
    public function index(Request $request, FinanceService $finance): View
    {
        [$filters, $errors] = $this->filters($request);

        $expenseQuery = $finance->expenses($filters);
        $summary = $finance->summary($filters);

        // Keep the messages of the expense, refund and cancel popups: filter
        // messages are added beside them instead of replacing them.
        $messages = $request->session()->get('errors') ?: new ViewErrorBag();

        if ($errors->isNotEmpty()) {
            $messages->put('default', $errors);
        }

        return view('finance.index', [
            'filters' => $filters,
            'years' => $finance->years(),
            'statuses' => FinanceService::STATUSES,
            'expenseCategories' => ExpenseCategory::orderBy('category_name')->get(),
            'summary' => $summary,
            'breakdown' => $finance->revenueBreakdown($filters, $summary),
            'expenseCategoryTotals' => $finance->expensesByCategory($filters),
            'expenseTotal' => (float) (clone $expenseQuery)->reorder()->sum('amount'),
            'expenses' => $expenseQuery
                ->paginate(FinanceService::ROWS, ['*'], 'expenses_page')
                ->onEachSide(1)
                ->withQueryString()
                ->fragment('expenses-report'),
            'sales' => $finance->sales($filters)
                ->paginate(FinanceService::ROWS, ['*'], 'sales_page')
                ->onEachSide(1)
                ->withQueryString()
                ->fragment('sales-log'),
            'discountLog' => $finance->discounts($filters)
                ->paginate(FinanceService::ROWS, ['*'], 'discounts_page')
                ->onEachSide(1)
                ->withQueryString()
                ->fragment('discount-log'),
            'errors' => $messages,
        ]);
    }

    public function cancelOrder(Request $request, Order $order, OrderActionService $actions): RedirectResponse
    {
        $validated = $request->validateWithBag('orderAction', [
            'reason' => ['required', 'string', 'min:3', 'max:250'],
            'restore_stock' => ['nullable', 'boolean'],
        ], [
            'reason.required' => 'Enter a reason for cancelling this order.',
            'reason.min' => 'The reason must be at least 3 characters.',
        ]);

        try {
            $actions->cancelOrder(
                $request->user(),
                $order,
                $validated['reason'],
                (bool) ($validated['restore_stock'] ?? false)
            );
        } catch (ValidationException $e) {
            throw $e->errorBag('orderAction');
        }

        $number = str_pad((string) $order->order_id, 4, '0', STR_PAD_LEFT);

        return back()->with('success', "Order #{$number} cancelled successfully.");
    }

    public function refundOrder(Request $request, Order $order, OrderActionService $actions): RedirectResponse
    {
        $validated = $request->validateWithBag('refund', [
            'refund_amount' => ['required', 'numeric', 'decimal:0,2', 'min:0.01', 'max:9999999999.99'],
            'refund_reason' => ['required', 'string', 'max:500'],
            'restore_stock' => ['nullable', 'boolean'],
        ], [
            'refund_amount.required' => 'Enter the refund amount.',
            'refund_amount.min' => 'Refund amount must be greater than ₱0.00.',
            'refund_reason.required' => 'Enter a reason for this refund.',
        ]);

        try {
            $actions->refundOrder(
                $request->user(),
                $order,
                $validated['refund_amount'],
                $validated['refund_reason'],
                (bool) ($validated['restore_stock'] ?? false)
            );
        } catch (ValidationException $e) {
            throw $e->errorBag('refund');
        }

        $number = str_pad((string) $order->order_id, 4, '0', STR_PAD_LEFT);

        return back()->with('success', "Refund recorded for Order #{$number}.");
    }

    /** Printable copy of the whole report, saved as PDF from the browser. */
    public function print(Request $request, FinanceService $finance): View
    {
        [$filters] = $this->filters($request);

        $expenses = $finance->expenses($filters)->get();
        $summary = $finance->summary($filters);

        return view('finance.print', [
            'filters' => $filters,
            'statuses' => FinanceService::STATUSES,
            'summary' => $summary,
            'breakdown' => $finance->revenueBreakdown($filters, $summary),
            'expenseCategoryTotals' => $finance->expensesByCategory($filters),
            'expenses' => $expenses,
            'expenseTotal' => (float) $expenses->sum('amount'),
            'sales' => $finance->sales($filters)->get(),
            'discountLog' => $finance->discounts($filters)->get(),
        ]);
    }

    /**
     * Invalid filters are ignored and reported. No redirect is used, so a
     * bad link cannot keep redirecting to itself.
     *
     * @return array{0: array<string, mixed>, 1: \Illuminate\Support\MessageBag}
     */
    private function filters(Request $request): array
    {
        $rules = [
            'year' => ['nullable', 'integer', 'between:2000,2100'],
            'month' => ['nullable', 'integer', 'between:1,12'],
            'status' => ['nullable', 'in:' . implode(',', array_keys(FinanceService::STATUSES))],
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d'],
        ];

        if ($request->filled('from')) {
            $rules['to'][] = 'after_or_equal:from';
        }

        $validator = Validator::make($request->only(array_keys($rules)), $rules, [
            'to.after_or_equal' => 'The "To" date must be the same as or later than the "From" date.',
        ]);

        $errors = $validator->errors();

        $filters = collect($request->only(array_keys($rules)))
            ->reject(fn ($value, $key) => $errors->has($key) || blank($value))
            ->all();

        return [$filters, $errors];
    }
}