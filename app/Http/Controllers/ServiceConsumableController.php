<?php

namespace App\Http\Controllers;

use App\Models\InventoryItem;
use App\Models\SellableItem;
use App\Models\ServiceConsumable;
use App\Services\PosService;
use App\Services\UnitConversionService;
use App\Http\Requests\StoreServiceConsumableRequest;
use App\Http\Requests\UpdateServiceConsumableRequest;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

class ServiceConsumableController extends Controller
{
    public function __construct(
        private UnitConversionService $conversionService,
        private PosService $posService
    ) {}

    public function index(SellableItem $laundry_service)
    {
        $this->ensureLaundryService($laundry_service);

        $consumables = $laundry_service->serviceConsumables()
            ->with([
                'inventoryItem.baseUnit',
                'unit',
            ])
            ->orderBy('service_consumable_id')
            ->get();

        $inventoryItems = InventoryItem::where('is_active', true)
            ->with([
                'baseUnit',
                'unitConversions.fromUnit',
            ])
            ->orderBy('item_name')
            ->get();

        return view('inventory.service-consumables.index', [
            'service' => $laundry_service,
            'consumables' => $consumables,
            'inventoryItems' => $inventoryItems,
            'unitMap' => $this->buildUnitMap($inventoryItems),
        ]);
    }

    public function store(
        StoreServiceConsumableRequest $request,
        SellableItem $laundry_service
    ) {
        $data = $request->validated();

        DB::transaction(function () use (
            $laundry_service,
            $data
        ) {
            $service = $this->lockService($laundry_service);

            $item = InventoryItem::lockForUpdate()
                ->findOrFail($data['inventory_item_id']);

            if (
                $service->serviceConsumables()
                ->where(
                    'inventory_item_id',
                    $item->inventory_item_id
                )
                ->exists()
            ) {
                throw ValidationException::withMessages([
                    'inventory_item_id' =>
                    'This consumable is already configured.',
                ]);
            }

            $this->conversionService->convertToBase(
                $item,
                (int) $data['unit_id'],
                (string) $data['quantity_required']
            );

            $service->serviceConsumables()->create($data);

            $this->posService->assertCommitmentsCoveredForItem($service->item_id, 'quantity_required');
        });

        return redirect()
            ->route(
                'inventory.laundry-services.consumables.index',
                $laundry_service
            )
            ->with('success', 'Service consumable added.');
    }

    public function edit(
        SellableItem $laundry_service,
        ServiceConsumable $service_consumable
    ) {
        $this->ensureLaundryService($laundry_service);

        $consumable = $laundry_service->serviceConsumables()
            ->with([
                'inventoryItem.baseUnit',
                'inventoryItem.unitConversions.fromUnit',
                'unit',
            ])
            ->findOrFail(
                $service_consumable->service_consumable_id
            );

        $inventoryItems = collect([
            $consumable->inventoryItem,
        ]);

        return view('inventory.service-consumables.edit', [
            'service' => $laundry_service,
            'consumable' => $consumable,
            'inventoryItems' => $inventoryItems,
            'unitMap' => $this->buildUnitMap($inventoryItems),
        ]);
    }

    public function update(
        UpdateServiceConsumableRequest $request,
        SellableItem $laundry_service,
        ServiceConsumable $service_consumable
    ) {
        $data = $request->validated();

        DB::transaction(function () use (
            $laundry_service,
            $service_consumable,
            $data
        ) {
            $service = $this->lockService($laundry_service);

            $consumable = $service->serviceConsumables()
                ->lockForUpdate()
                ->findOrFail(
                    $service_consumable->service_consumable_id
                );

            $item = InventoryItem::lockForUpdate()
                ->findOrFail($consumable->inventory_item_id);

            $this->conversionService->convertToBase(
                $item,
                (int) $data['unit_id'],
                (string) $data['quantity_required']
            );

            $consumable->update($data);

            $this->posService->assertCommitmentsCoveredForItem($service->item_id, 'quantity_required');
        });

        return redirect()
            ->route(
                'inventory.laundry-services.consumables.index',
                $laundry_service
            )
            ->with('success', 'Service consumable updated.');
    }

    public function destroy(
        SellableItem $laundry_service,
        ServiceConsumable $service_consumable
    ) {
        DB::transaction(function () use (
            $laundry_service,
            $service_consumable
        ) {
            $service = $this->lockService($laundry_service);

            $consumable = $service->serviceConsumables()
                ->lockForUpdate()
                ->findOrFail(
                    $service_consumable->service_consumable_id
                );

            $consumable->delete();
        });

        return redirect()
            ->route(
                'inventory.laundry-services.consumables.index',
                $laundry_service
            )
            ->with('success', 'Service consumable removed.');
    }

    private function ensureLaundryService(
        SellableItem $service
    ): void {
        abort_unless(
            $service->item_type === 'laundry',
            404
        );
    }

    private function lockService(
        SellableItem $service
    ): SellableItem {
        $lockedService = SellableItem::lockForUpdate()
            ->findOrFail($service->item_id);

        $this->ensureLaundryService($lockedService);

        return $lockedService;
    }

    /**
     * @param Collection<int, InventoryItem> $inventoryItems
     */
    private function buildUnitMap(
        Collection $inventoryItems
    ): array {
        $map = [];

        foreach ($inventoryItems as $item) {
            $units = [
                [
                    'id' => (string) $item->base_unit_id,
                    'label' => $item->baseUnit->unit_name
                        . ' (' . $item->baseUnit->abbreviation . ')',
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
                ];
            }

            $map[(string) $item->inventory_item_id] = $units;
        }

        return $map;
    }
}
