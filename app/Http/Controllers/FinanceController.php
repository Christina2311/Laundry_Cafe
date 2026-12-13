<?php

namespace App\Http\Controllers;

use App\Services\FinanceService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\View\View;

class FinanceController extends Controller
{
    public function index(Request $request, FinanceService $finance): View
    {
        [$filters, $errors] = $this->filters($request);

        $expenseQuery = $finance->expenses($filters);

        return view('finance.index', [
            'filters' => $filters,
            'years' => $finance->years(),
            'statuses' => FinanceService::STATUSES,
            'summary' => $finance->summary($filters),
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
        ])->withErrors($errors);
    }

    /** Printable copy of the whole report, saved as PDF from the browser. */
    public function print(Request $request, FinanceService $finance): View
    {
        [$filters] = $this->filters($request);

        $expenses = $finance->expenses($filters)->get();

        return view('finance.print', [
            'filters' => $filters,
            'statuses' => FinanceService::STATUSES,
            'summary' => $finance->summary($filters),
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