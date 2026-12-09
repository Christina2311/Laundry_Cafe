<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateAreaBudgetRequest;
use App\Models\AreaBudget;
use Illuminate\Http\RedirectResponse;

class AreaBudgetController extends Controller
{
    public function update(
        UpdateAreaBudgetRequest $request,
        string $area
    ): RedirectResponse {
        $budget = AreaBudget::where('area', $area)->firstOrFail();

        $budget->update([
            'period' => $request->validated('period'),
            'amount' => $request->validated('amount'),
            'updated_by' => $request->user()->id,
        ]);

        return redirect()
            ->route('inventory.items.index')
            ->with('success', ucfirst($area) . ' budget updated successfully.');
    }
}
