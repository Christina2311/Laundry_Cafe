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

        $label = $area === 'cafe' ? 'Café' : ucfirst($area);

        return redirect()
            ->route('purchases.index')
            ->with('success', $label . ' budget updated successfully.');
    }
}
