<?php

namespace App\Services;

use App\Models\Purchase;
use App\Models\InventoryItem;
use App\Models\User;
use App\Models\StockMovement;
use Brick\Math\BigDecimal;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PurchaseCancellationService
{
    public function __construct(
        private InventoryService $inventoryService,
        private PosService $posService
    ) {}

    public function cancel(
        int $purchaseId,
        int $recordedBy
    ): Purchase {
        return DB::transaction(function () use (
            $purchaseId,
            $recordedBy
        ) {
            // Lock the purchase.
            $purchase = Purchase::lockForUpdate()
                ->findOrFail($purchaseId);

            // Validate the responsible user.
            $user = User::findOrFail($recordedBy);

            if (!$user->isActive() || !$user->isOwner()) {
                throw ValidationException::withMessages([
                    'recorded_by' =>
                    'Only an active Owner can cancel purchases.',
                ]);
            }

            // Prevent duplicate cancellation.
            if (!in_array(
                $purchase->purchase_status,
                ['pending', 'received'],
                true
            )) {
                throw ValidationException::withMessages([
                    'purchase' =>
                    'This purchase cannot be cancelled.',
                ]);
            }

            // Lock purchase details.
            $details = $purchase->purchaseDetails()
                ->orderBy('inventory_item_id')
                ->orderBy('purchase_detail_id')
                ->lockForUpdate()
                ->get();

            // Pending purchases require no stock reversal.
            if ($purchase->purchase_status === 'pending') {

                $existingMovement = StockMovement::whereIn(
                    'purchase_detail_id',
                    $details->pluck('purchase_detail_id')
                )->lockForUpdate()->first();

                if ($existingMovement) {
                    throw ValidationException::withMessages([
                        'purchase' =>
                        'Pending purchase has unexpected stock movements.',
                    ]);
                }

                $purchase->purchase_status = 'cancelled';

                $purchase->save();

                return $purchase;
            }

            // Received purchases must have purchase details.
            if ($details->isEmpty()) {
                throw ValidationException::withMessages([
                    'purchase' =>
                    'This purchase has no items to reverse.',
                ]);
            }

            // Lock all affected inventory items.
            $inventoryIds = $details
                ->pluck('inventory_item_id')
                ->unique()
                ->sort()
                ->values();

            $inventoryItems = InventoryItem::whereIn(
                'inventory_item_id',
                $inventoryIds
            )
                ->orderBy('inventory_item_id')
                ->lockForUpdate()
                ->get()
                ->keyBy('inventory_item_id');

            // Aggregate quantities per inventory item.
            $requirements = [];

            foreach ($details as $detail) {

                $itemId = $detail->inventory_item_id;

                $quantity = BigDecimal::of(
                    $detail->base_quantity
                );

                if ($quantity->isLessThanOrEqualTo('0')) {
                    throw ValidationException::withMessages([
                        'items' =>
                        'Invalid purchase quantity.',
                    ]);
                }

                $requirements[$itemId] = (
                    $requirements[$itemId] ?? BigDecimal::zero()
                )->plus($quantity);
            }

            $reserved = $this->posService->reservedStock($inventoryIds->all());

            // Validate stock before reversing anything.
            foreach ($requirements as $itemId => $required) {

                $item = $inventoryItems->get($itemId);

                if (!$item || !$item->is_active) {
                    throw ValidationException::withMessages([
                        'items' =>
                        'One or more inventory items are unavailable.',
                    ]);
                }

                $available = BigDecimal::of(
                    $item->current_stock
                );
                $res = BigDecimal::of($reserved[$itemId] ?? '0');

                if ($available->minus($res)->isLessThan($required)) {
                    $msg = $res->isPositive()
                        ? "Cannot cancel purchase. {$res} of {$item->item_name} is reserved for unpaid Pay Later orders (Available: {$available}, Required to reverse: {$required})."
                        : "Cannot cancel purchase. Insufficient stock for {$item->item_name}. Available: {$available}. Required: {$required}.";

                    throw ValidationException::withMessages([
                        'inventory' => $msg,
                    ]);
                }
            }

            // Update status within the same transaction.
            $purchase->purchase_status = 'cancelled';

            $purchase->save();

            // Reverse each original purchase detail.
            foreach ($details as $detail) {

                $this->inventoryService->stockOut(
                    inventoryItemId: $detail->inventory_item_id,

                    quantity: $detail->base_quantity,

                    recordedBy: $recordedBy,

                    reason: 'purchase_reversal',

                    source: [
                        'purchase_detail_id' =>
                        $detail->purchase_detail_id,
                    ],

                    remarks: "Cancelled purchase #{$purchase->purchase_id}"
                );
            }

            return $purchase;
        });
    }
}
