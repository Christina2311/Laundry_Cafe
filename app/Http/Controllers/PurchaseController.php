<?php

namespace App\Http\Controllers;

use App\Models\Purchase;
use App\Models\Supplier;
use App\Models\InventoryItem;
use App\Http\Requests\StorePurchaseRequest;
use App\Http\Requests\UpdatePurchaseRequest;
use App\Services\BudgetService;
use App\Services\PurchaseCalculationService;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use App\Services\PurchaseReceivingService;
use App\Services\PurchaseCancellationService;
use App\Models\StockMovement;

class PurchaseController extends Controller
{
    public function __construct(
        private PurchaseCalculationService $calculationService,
        private PurchaseReceivingService $receivingService,
        private PurchaseCancellationService $cancellationService,
        private BudgetService $budgetService
    ) {}

    public function index(Request $request): View
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:150'],
            'status' => ['nullable', 'in:pending,received,cancelled'],
            'source_type' => ['nullable', 'in:supplier,store,other'],
            'date_from' => ['nullable', 'date_format:Y-m-d'],
            'date_to' => [
                'nullable',
                'date_format:Y-m-d',
                ...($request->filled('date_from')
                    ? ['after_or_equal:date_from']
                    : []),
            ],
        ]);

        $search = trim($filters['search'] ?? '');

        // Build the filtered purchase query.
        $query = Purchase::query()
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($query) use ($search) {
                    $query->where(
                        'source_name',
                        'like',
                        "%{$search}%"
                    )->orWhere(
                        'receipt_number',
                        'like',
                        "%{$search}%"
                    )->orWhereHas(
                        'supplier',
                        fn($supplier) => $supplier->where(
                            'supplier_name',
                            'like',
                            "%{$search}%"
                        )
                    );

                    if (ctype_digit($search)) {
                        $query->orWhere('purchase_id', $search);
                    }
                });
            })
            ->when(
                !empty($filters['status']),
                fn($query) => $query->where(
                    'purchase_status',
                    $filters['status']
                )
            )
            ->when(
                !empty($filters['source_type']),
                fn($query) => $query->where(
                    'source_type',
                    $filters['source_type']
                )
            )
            ->when(
                !empty($filters['date_from']),
                fn($query) => $query->whereDate(
                    'purchase_date',
                    '>=',
                    $filters['date_from']
                )
            )
            ->when(
                !empty($filters['date_to']),
                fn($query) => $query->whereDate(
                    'purchase_date',
                    '<=',
                    $filters['date_to']
                )
            );

        // Calculate totals across all matching records.
        $filteredSummary = [
            'count' => (clone $query)->count(),

            'received_total' => (clone $query)
                ->where('purchase_status', 'received')
                ->sum('total_amount'),
        ];

        // Retrieve paginated records.
        $purchases = $query
            ->with(['supplier', 'recordedBy'])
            ->withCount('purchaseDetails')
            ->orderByDesc('purchase_date')
            ->orderByDesc('purchase_id')
            ->paginate(15)
            ->withQueryString();

        return view('purchases.index', [
            'purchases' => $purchases,

            'filters' => $filters,

            'filteredSummary' => $filteredSummary,

            'summary' => [
                'pending' => Purchase::where(
                    'purchase_status',
                    'pending'
                )->count(),

                'received' => Purchase::where(
                    'purchase_status',
                    'received'
                )->count(),

                'cancelled' => Purchase::where(
                    'purchase_status',
                    'cancelled'
                )->count(),
            ],
        ]);
    }

    public function create(): View
    {
        return view('purchases.create', $this->formData());
    }

    public function store(
        StorePurchaseRequest $request
    ): RedirectResponse {
        $data = $request->validated();

        $purchase = DB::transaction(function () use ($data, $request) {
            $this->lockInventoryItems($data['items']);

            $calculation = $this->calculationService
                ->calculate($data['items']);

            $purchase = Purchase::create([
                'supplier_id' => $data['supplier_id'] ?? null,

                'recorded_by' => $request->user()->id,

                'source_type' => $data['source_type'],

                'source_name' => $data['source_name'] ?? null,

                'receipt_number' => $data['receipt_number'] ?? null,

                'purchase_date' => $data['purchase_date'],

                'purchase_status' => 'pending',

                'total_amount' => $calculation['total_amount'],
            ]);

            $purchase->purchaseDetails()->createMany(
                $calculation['details']
            );

            return $purchase;
        });

        return redirect()
            ->route('purchases.show', $purchase)
            ->with('success', 'Purchase created successfully.');
    }

    public function show(Purchase $purchase): View
    {
        $purchase->load([
            'supplier',
            'recordedBy',
            'purchaseDetails.inventoryItem.baseUnit',
            'purchaseDetails.purchaseUnit',
        ]);

        $stockMovements = StockMovement::whereIn(
            'purchase_detail_id',
            $purchase->purchaseDetails->pluck('purchase_detail_id')
        )
            ->with([
                'inventoryItem.baseUnit',
                'recordedBy',
            ])
            ->orderBy('movement_date')
            ->orderBy('movement_id')
            ->get();

        return view('purchases.show', [
            'purchase' => $purchase,
            'stockMovements' => $stockMovements,
        ]);
    }

    public function edit(Purchase $purchase): View
    {
        $this->ensurePending($purchase);

        $purchase->load('purchaseDetails');

        return view('purchases.edit', array_merge(
            $this->formData(),
            ['purchase' => $purchase]
        ));
    }

    public function update(
        UpdatePurchaseRequest $request,
        Purchase $purchase
    ): RedirectResponse {
        $data = $request->validated();

        DB::transaction(function () use ($purchase, $data) {
            $purchase = Purchase::whereKey(
                $purchase->purchase_id
            )->lockForUpdate()->firstOrFail();

            $this->ensurePending($purchase);

            $this->lockInventoryItems($data['items']);

            $calculation = $this->calculationService
                ->calculate($data['items']);

            $purchase->update([
                'supplier_id' => $data['supplier_id'] ?? null,

                'source_type' => $data['source_type'],

                'source_name' => $data['source_name'] ?? null,

                'receipt_number' => $data['receipt_number'] ?? null,

                'purchase_date' => $data['purchase_date'],

                'total_amount' => $calculation['total_amount'],
            ]);

            $purchase->purchaseDetails()->delete();

            $purchase->purchaseDetails()->createMany(
                $calculation['details']
            );
        });

        return redirect()
            ->route('purchases.show', $purchase)
            ->with('success', 'Purchase updated successfully.');
    }

    public function receive(
        Request $request,
        Purchase $purchase
    ): RedirectResponse {
        $this->receivingService->receive(
            purchaseId: $purchase->purchase_id,
            recordedBy: $request->user()->id
        );

        $message = 'Purchase received successfully. Inventory stock has been updated.';

        foreach ($this->budgetService->summary() as $budget) {
            if ($budget['is_over']) {
                $message .= ' Warning: the ' . $budget['label'] . ' budget is over by ₱'
                    . number_format(abs($budget['left']), 2) . '.';
            }
        }

        return redirect()
            ->route('purchases.show', $purchase)
            ->with('success', $message);
    }

    public function cancel(
        Request $request,
        Purchase $purchase
    ): RedirectResponse {

        $this->cancellationService->cancel(
            purchaseId: $purchase->purchase_id,
            recordedBy: $request->user()->id
        );

        return redirect()
            ->route('purchases.show', $purchase)
            ->with(
                'success',
                'Purchase cancelled successfully.'
            );
    }

    private function ensurePending(Purchase $purchase): void
    {
        if ($purchase->purchase_status !== 'pending') {
            throw ValidationException::withMessages([
                'purchase' => 'Only pending purchases can be edited.',
            ]);
        }
    }

    private function lockInventoryItems(array $items): void
    {
        $ids = collect($items)
            ->pluck('inventory_item_id')
            ->map(fn($id) => (int) $id)
            ->unique()
            ->sort()
            ->values();

        $inventoryItems = InventoryItem::whereIn(
            'inventory_item_id',
            $ids
        )->orderBy('inventory_item_id')
            ->lockForUpdate()
            ->get();

        if (
            $inventoryItems->count() !== $ids->count()
            || $inventoryItems->contains(
                fn($item) => !$item->is_active
            )
        ) {
            throw ValidationException::withMessages([
                'items' => 'One or more inventory items are unavailable.',
            ]);
        }
    }

    private function formData(): array
    {
        $suppliers = Supplier::orderBy('supplier_name')->get();

        $inventoryItems = InventoryItem::where('is_active', true)
            ->with([
                'category',
                'baseUnit',
                'unitConversions.fromUnit',
            ])
            ->orderBy('item_name')
            ->get();

        $itemMap = [];

        foreach ($inventoryItems as $item) {
            $units = [
                [
                    'id' => (string) $item->base_unit_id,
                    'label' => $item->baseUnit->unit_name
                        . ' (' . $item->baseUnit->abbreviation . ')',
                    'factor' => '1',
                ],
            ];

            foreach ($item->unitConversions as $conversion) {
                if (
                    (int) $conversion->to_unit_id
                    !== (int) $item->base_unit_id
                ) {
                    continue;
                }

                $units[] = [
                    'id' => (string) $conversion->from_unit_id,

                    'label' => $conversion->fromUnit->unit_name
                        . ' (' . $conversion->fromUnit->abbreviation . ')',

                    'factor' => $conversion->conversion_factor,
                ];
            }

            $itemMap[(string) $item->inventory_item_id] = [
                'name' => $item->item_name,
                'area' => $item->category->area,
                'base_unit' => $item->baseUnit->abbreviation,
                'units' => $units,
            ];
        }

        // Budget room left per area for the current period (for the warning).
        $budgets = collect($this->budgetService->summary())
            ->map(fn ($budget) => [
                'label' => $budget['label'],
                'period' => $budget['period'],
                'is_set' => $budget['is_set'],
                'left' => $budget['left'],
            ])
            ->all();

        return compact(
            'suppliers',
            'inventoryItems',
            'itemMap',
            'budgets'
        );
    }
}
