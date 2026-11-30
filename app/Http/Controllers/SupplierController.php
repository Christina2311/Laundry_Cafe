<?php

namespace App\Http\Controllers;

use App\Models\Supplier;
use App\Http\Requests\StoreSupplierRequest;
use App\Http\Requests\UpdateSupplierRequest;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class SupplierController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:150'],
        ]);

        $search = trim($filters['search'] ?? '');

        $suppliers = Supplier::query()
            ->withCount('purchases')
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($query) use ($search) {
                    $query->where(
                        'supplier_name',
                        'like',
                        "%{$search}%"
                    )->orWhere(
                        'contact_number',
                        'like',
                        "%{$search}%"
                    )->orWhere(
                        'address',
                        'like',
                        "%{$search}%"
                    );
                });
            })
            ->orderBy('supplier_name')
            ->paginate(15)
            ->withQueryString();

        return view('purchases.suppliers.index', [
            'suppliers' => $suppliers,
            'search' => $search,
        ]);
    }

    public function create(): View
    {
        return view('purchases.suppliers.create');
    }

    public function store(
        StoreSupplierRequest $request
    ): RedirectResponse {
        Supplier::create($request->validated());

        return redirect()
            ->route('purchases.suppliers.index')
            ->with('success', 'Supplier created successfully.');
    }

    public function edit(Supplier $supplier): View
    {
        return view('purchases.suppliers.edit', [
            'supplier' => $supplier,
        ]);
    }

    public function update(
        UpdateSupplierRequest $request,
        Supplier $supplier
    ): RedirectResponse {
        $supplier->update($request->validated());

        return redirect()
            ->route('purchases.suppliers.index')
            ->with('success', 'Supplier updated successfully.');
    }
}
