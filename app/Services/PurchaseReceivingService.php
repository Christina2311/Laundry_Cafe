<?php

namespace App\Services;

use App\Models\Purchase;
use App\Models\InventoryItem;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PurchaseReceivingService
{
    public function __construct(
        private InventoryService $inventoryService
    ) {}

    public function receive(
        int $purchaseId,
        int $recordedBy
    ): Purchase {
        return DB::transaction(function () use (
            $purchaseId,
            $recordedBy
        ) {
            // Lock the purchase to prevent duplicate receiving.
            $purchase = Purchase::lockForUpdate()
                ->findOrFail($purchaseId);

            // Only pending purchases can be received.
            if ($purchase->purchase_status !== 'pending') {
                throw ValidationException::withMessages([
                    'purchase' =>
                    'Only pending purchases can be received.',
                ]);
            }

            // Retrieve and lock the purchase details.
            $details = $purchase->purchaseDetails()
                ->orderBy('inventory_item_id')
                ->orderBy('purchase_detail_id')
                ->lockForUpdate()
                ->get();

            if ($details->isEmpty()) {
                throw ValidationException::withMessages([
                    'purchase' =>
                    'A purchase must contain at least one item.',
                ]);
            }

            // Lock all affected inventory items in consistent order.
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
                ->get();

            if (
                $inventoryItems->count()
                !== $inventoryIds->count()
            ) {
                throw ValidationException::withMessages([
                    'items' =>
                    'One or more inventory items no longer exist.',
                ]);
            }

            // Validate that all purchased items are active.
            foreach ($inventoryItems as $item) {
                if (!$item->is_active) {
                    throw ValidationException::withMessages([
                        'items' =>
                        "{$item->item_name} is inactive.",
                    ]);
                }
            }

            // Validate the responsible user.
            $user = User::findOrFail($recordedBy);

            if (!$user->isActive() || !$user->isOwner()) {
                throw ValidationException::withMessages([
                    'recorded_by' =>
                    'Only an active Owner can receive purchases.',
                ]);
            }

            // InventoryService requires a received purchase.
            $purchase->purchase_status = 'received';

            $purchase->save();

            // Automatically increase inventory stock.
            foreach ($details as $detail) {
                $this->inventoryService->stockIn(
                    inventoryItemId: $detail->inventory_item_id,

                    quantity: $detail->base_quantity,

                    recordedBy: $recordedBy,

                    reason: 'purchase',

                    source: [
                        'purchase_detail_id' =>
                        $detail->purchase_detail_id,
                    ],

                    remarks: "Received purchase #{$purchase->purchase_id}"
                );
            }

            return $purchase;
        });
    }
}
