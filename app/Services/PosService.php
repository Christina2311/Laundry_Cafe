<?php

namespace App\Services;

use App\Models\AppSetting;
use App\Models\Discount;
use App\Models\InventoryItem;
use App\Models\LaundryOrder;
use App\Models\LaundryStatusHistory;
use App\Models\Order;
use App\Models\OrderDetail;
use App\Models\OrderDetailModifier;
use App\Models\Payment;
use App\Models\Recipe;
use App\Models\SellableItem;
use App\Models\ServiceConsumable;
use App\Models\User;
use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PosService
{
    private const MAX_AMOUNT = '9999999999.99';

    private const SELF_SERVICE_MAX_KG = '8';

    /**
     * Laundry services are grouped by the start of their name.
     * A name without one of these is offered under Drop Off.
     */
    private const LAUNDRY_PREFIXES = [
        'Self Add On - ' => 'self_extra',
        'Self Service - ' => 'self_service',
        'Add On - ' => 'add_on',
        'Full Service - ' => 'drop_off',
    ];

    public function __construct(
        private InventoryService $inventory,
        private UnitConversionService $conversion
    ) {
    }

    /**
     * Product cards. A café card is one menu item, and its sellable items
     * are the choices (e.g. Hot / Cold). Each laundry service is its own card.
     */
    public function products(): Collection
    {
        $items = SellableItem::query()
            ->with(['menuItem', 'modifierGroups.options'])
            ->where('is_active', true)
            ->where(function ($query) {
                $query->where('item_type', 'laundry')
                    ->orWhereHas('menuItem', fn ($menu) => $menu->where('is_active', true));
            })
            ->orderBy('item_id')
            ->get();

        return $items
            ->groupBy(fn (SellableItem $item) => $item->item_type === 'cafe'
                ? 'menu-' . $item->menu_item_id
                : 'item-' . $item->item_id)
            ->map(function (Collection $group, string $key) {
                $first = $group->first();
                $isCafe = $first->item_type === 'cafe';
                $name = $isCafe ? $first->menuItem->menu_item_name : $first->item_name;

                return [
                    'key' => $key,
                    'name' => $name,
                    'description' => $isCafe
                        ? (string) $first->menuItem->description
                        : 'Laundry service',
                    'category' => $isCafe ? $first->menuItem->category : 'Laundry',
                    'laundry' => !$isCafe,
                    'counts_as_load' => !$isCafe && (bool) $first->counts_as_load,
                    'counts_as_piece' => !$isCafe && (bool) $first->counts_as_piece,
                    ...($isCafe ? [] : $this->laundryGroup($first->item_name)),
                    'variants' => $group->map(fn (SellableItem $item) => [
                        'id' => $item->item_id,
                        'label' => $this->variantLabel($item->item_name, $name),
                        'price' => (string) $item->current_price,
                        'groups' => $item->modifierGroups
                            ->filter(fn ($modifierGroup) => $modifierGroup->options->isNotEmpty())
                            ->map(fn ($modifierGroup) => [
                                'id' => $modifierGroup->modifier_group_id,
                                'name' => $modifierGroup->group_name,
                                'required' => $modifierGroup->is_required,
                                'options' => $modifierGroup->options->map(fn ($option) => [
                                    'id' => $option->modifier_option_id,
                                    'name' => $option->option_name,
                                    'price' => (string) $option->additional_price,
                                ])->values(),
                            ])->values(),
                    ])->values(),
                ];
            })
            ->sortBy('name', SORT_NATURAL | SORT_FLAG_CASE)
            ->values();
    }

    /** Basket tags of laundry that has not been claimed yet. */
    public function usedBasketTags(): Collection
    {
        return LaundryOrder::whereNotNull('basket_tag')
            ->whereNotIn('laundry_status', ['claimed', 'cancelled'])
            ->pluck('basket_tag');
    }

    public function discounts(): Collection
    {
        return Discount::where('is_active', true)
            ->orderBy('discount_id')
            ->get()
            ->map(fn (Discount $discount) => [
                'id' => $discount->discount_id,
                'name' => $discount->discount_name,
                'percentage' => (string) $discount->discount_percentage,
            ])
            ->values();
    }

    /**
     * Saves the order, its payment, laundry record and stock deductions.
     * Everything is rolled back if any step fails.
     */
    public function checkout(User $user, array $data): array
    {
        return DB::transaction(function () use ($user, $data) {

            $lines = $this->buildLines($data['items']);

            $hasCafe = $lines->contains(fn ($line) => $line['item']->item_type === 'cafe');
            $laundryLines = $lines->filter(fn ($line) => $line['item']->item_type === 'laundry');
            $customer = trim($data['customer_name'] ?? '');

            if ($hasCafe && empty($data['order_type'])) {
                $this->fail('order_type', 'Choose Dine In or Take Out.');
            }

            // Pay Later (pay after the service) is available whenever the order includes laundry.
            $payLater = $data['payment_method'] === 'pay_later';

            if ($payLater && $laundryLines->isEmpty()) {
                $this->fail('payment_method', 'Pay Later is only available when the order includes laundry.');
            }

            $load = $laundryLines->isEmpty()
                ? null
                : $this->checkLoad($laundryLines, $data['laundry'] ?? []);

            // ---- Amounts ----
            $subtotal = $lines->reduce(
                fn (BigDecimal $sum, array $line) => $sum->plus($line['total']),
                BigDecimal::of('0.00')
            );

            $discount = null;

            if (!empty($data['discount_id'])) {
                $discount = Discount::where('is_active', true)->find($data['discount_id']);

                if (!$discount) {
                    $this->fail('discount_id', 'That discount is no longer available.');
                }
            }

            $discountAmount = $discount
                ? $subtotal->multipliedBy((string) $discount->discount_percentage)
                    ->dividedBy(100, 2, RoundingMode::HalfUp)
                : BigDecimal::of('0.00');

            $total = $subtotal->minus($discountAmount);

            if ($subtotal->isGreaterThan(self::MAX_AMOUNT) || $total->isLessThan('0')) {
                $this->fail('items', 'The order total is not valid.');
            }

            if (!$total->isEqualTo((string) $data['expected_total'])) {
                $this->fail('expected_total', 'Prices or discounts have changed. Refresh the page and try again.');
            }

            $isCash = $data['payment_method'] === 'cash';
            $received = $isCash ? BigDecimal::of((string) $data['amount_received']) : $total;

            if ($received->isLessThan($total)) {
                $this->fail('amount_received', 'The amount received is less than the total.');
            }

            $change = $received->minus($total);

            // ---- Order ----
            $now = now();

            $order = Order::create([
                'processed_by' => $user->id,
                'discount_id' => $discount?->discount_id,
                // Kept on the order so the discount log never changes after the sale.
                'discount_name' => $discount?->discount_name,
                'discount_percentage' => $discount?->discount_percentage,
                'order_type' => $hasCafe ? $data['order_type'] : null,
                'order_datetime' => $now,
                // An unpaid laundry order stays pending until payment is collected.
                'order_status' => $payLater ? 'pending' : 'completed',
                'subtotal' => $this->money($subtotal),
                'discount_amount' => $this->money($discountAmount),
                'total_amount' => $this->money($total),
                'notes' => $this->orderNotes($lines),
            ]);

            // Payment is saved first: stock can only leave for a paid order. A Pay Later
            // laundry order has no payment yet: it is collected on the Laundry page,
            // and reports only count the sale once that payment exists.
            if (!$payLater) {
                Payment::create([
                    'order_id' => $order->order_id,
                    'payment_method' => $data['payment_method'],
                    'reference_number' => $isCash ? null : $data['gcash_reference'],
                    'amount_paid' => $this->money($total),
                    'payment_status' => 'verified',
                    'verified_by' => $user->id,
                    'payment_date' => $now,
                    'verification_date' => $now,
                ]);
            }

            $deductions = [];
            $untracked = [];

            foreach ($lines as $line) {
                $detail = OrderDetail::create([
                    'order_id' => $order->order_id,
                    'item_id' => $line['item']->item_id,
                    'quantity' => $line['quantity'],
                    'unit_price' => (string) $line['item']->current_price,
                    'line_total' => $this->money($line['total']),
                ]);

                foreach ($line['options'] as $option) {
                    OrderDetailModifier::create([
                        'order_detail_id' => $detail->order_detail_id,
                        'modifier_option_id' => $option->modifier_option_id,
                        'additional_price' => (string) $option->additional_price,
                        'quantity' => $line['quantity'],
                    ]);
                }

                ['configured' => $configured, 'needs' => $needs] = $this->stockNeeds($line);

                if (!$configured) {
                    $untracked[] = $line['item']->item_name;
                }

                foreach ($needs as $inventoryItemId => $quantity) {
                    $deductions[] = [
                        'inventory_item_id' => $inventoryItemId,
                        'quantity' => (string) $quantity,
                        'detail_id' => $detail->order_detail_id,
                        'reason' => $line['item']->item_type === 'laundry'
                            ? 'laundry_consumption'
                            : 'sale',
                    ];
                }
            }

            // ---- Laundry ----
            if ($laundryLines->isNotEmpty()) {
                // A self service customer does the washing, so once the order is paid there
                // is nothing left to track and it is closed right away. Pay Later stays open
                // until payment is collected on the Laundry page.
                $laundryStatus = $load['service_mode'] === 'self_service' && !$payLater ? 'claimed' : 'pending';

                $laundry = LaundryOrder::create([
                    'order_id' => $order->order_id,
                    'customer_name' => $customer === '' ? 'Walk-in' : $customer,
                    'service_mode' => $load['service_mode'],
                    'basket_tag' => $load['basket_tag'],
                    'load_weight' => $load['load_weight'],
                    'total_loads' => $laundryLines
                        ->filter(fn ($line) => $line['item']->counts_as_load)
                        ->sum('quantity'),
                    'total_pieces' => $laundryLines
                        ->filter(fn ($line) => $line['item']->counts_as_piece)
                        ->sum('quantity'),
                    'requested_pickup_datetime' => $data['pickup_datetime'] ?? null,
                    'laundry_status' => $laundryStatus,
                    'special_instructions' => $data['laundry_instructions'] ?? null,
                ]);

                LaundryStatusHistory::create([
                    'laundry_order_id' => $laundry->laundry_order_id,
                    'changed_by' => $user->id,
                    'previous_status' => null,
                    'new_status' => $laundryStatus,
                    'changed_at' => $now,
                    'remarks' => 'Created from Point of Sale',
                ]);
            }

            // ---- Stock ----
            // Inventory only allows deductions for a completed, paid order. A Pay Later
            // order deducts when payment is collected (deductLaundryStock), so we lock the
            // affected inventory items and ensure on-hand stock covers both this order and
            // all open Pay Later reservations before allowing either paid or Pay Later sales.
            $this->ensureStockAvailable($deductions, $order->order_id);

            if ($payLater) {
                $deductions = [];
            }

            $this->deduct($deductions, $user, $order);

            return [
                'order_number' => str_pad((string) $order->order_id, 4, '0', STR_PAD_LEFT),
                'total' => $this->money($total),
                'change' => $this->money($change),
                'paid' => !$payLater,
                'untracked' => array_values(array_unique($untracked)),
            ];
        }, 3);
    }

    /**
     * Takes stock out for a laundry order that was saved with Pay Later. Call it
     * inside a transaction, after the payment is saved and the order is completed.
     *
     * @return string[] Services that have no consumables set up.
     */
    public function deductLaundryStock(User $user, Order $order): array
    {
        $details = OrderDetail::with('modifiers.modifierOption.ingredients.inventoryItem')
            ->where('order_id', $order->order_id)
            ->get();
        $items = SellableItem::whereIn('item_id', $details->pluck('item_id'))->get()->keyBy('item_id');

        $deductions = [];
        $untracked = [];

        foreach ($details as $detail) {
            $item = $items->get($detail->item_id);

            if (!$item) {
                continue;
            }

            $options = $detail->modifiers
                ->map(fn ($modifier) => $modifier->modifierOption)
                ->filter()
                ->values();

            ['configured' => $configured, 'needs' => $needs] = $this->stockNeeds([
                'item' => $item,
                'quantity' => (int) $detail->quantity,
                'options' => $options,
            ]);

            if (!$configured) {
                $untracked[] = $item->item_name;
            }

            foreach ($needs as $inventoryItemId => $quantity) {
                $deductions[] = [
                    'inventory_item_id' => $inventoryItemId,
                    'quantity' => (string) $quantity,
                    'detail_id' => $detail->order_detail_id,
                    'reason' => $item->item_type === 'laundry' ? 'laundry_consumption' : 'sale',
                ];
            }
        }

        $this->deduct($deductions, $user, $order);

        return array_values(array_unique($untracked));
    }

    /** Stock deductions, in the same lock order every time to avoid deadlocks. */
    private function deduct(array $deductions, User $user, Order $order): void
    {
        usort($deductions, fn ($a, $b) => [$a['inventory_item_id'], $a['detail_id']]
            <=> [$b['inventory_item_id'], $b['detail_id']]);

        foreach ($deductions as $deduction) {
            $this->inventory->stockOut(
                $deduction['inventory_item_id'],
                $deduction['quantity'],
                $user->id,
                $deduction['reason'],
                ['order_detail_id' => $deduction['detail_id']],
                'POS order #' . $order->order_id
            );
        }
    }

    /**
     * Base-unit quantities currently committed to open unpaid (Pay Later) orders
     * whose stock has not yet been deducted.
     *
     * @param array<int>|null $inventoryItemIds
     * @return array<int, string> Keyed by inventory_item_id
     */
    public function reservedStock(?array $inventoryItemIds = null, ?int $excludeOrderId = null): array
    {
        $orders = Order::query()
            ->with([
                'orderDetails.sellableItem',
                'orderDetails.modifiers.modifierOption.ingredients.inventoryItem',
            ])
            ->where('order_status', '!=', 'cancelled')
            ->whereDoesntHave('payment')
            ->when($excludeOrderId !== null, fn ($q) => $q->where('order_id', '!=', $excludeOrderId))
            ->get();

        $reserved = [];
        $filter = $inventoryItemIds !== null ? array_flip($inventoryItemIds) : null;

        foreach ($orders as $pendingOrder) {
            foreach ($pendingOrder->orderDetails as $detail) {
                $item = $detail->sellableItem;
                if (!$item) {
                    continue;
                }

                $options = $detail->modifiers
                    ->map(fn ($modifier) => $modifier->modifierOption)
                    ->filter()
                    ->values();

                ['needs' => $needs] = $this->stockNeeds([
                    'item' => $item,
                    'quantity' => (int) $detail->quantity,
                    'options' => $options,
                ], skipUnavailable: true);

                foreach ($needs as $id => $qty) {
                    if ($filter !== null && !isset($filter[$id])) {
                        continue;
                    }
                    $reserved[$id] = (string) BigDecimal::of($qty)->plus($reserved[$id] ?? '0');
                }
            }
        }

        return $reserved;
    }

    /**
     * Ensures updated recipes/consumables do not exceed available stock for
     * open unpaid Pay Later orders already referencing the sellable item.
     */
    public function assertCommitmentsCoveredForItem(int $sellableItemId, string $errorField = 'inventory_item_id'): void
    {
        $hasOpenPayLater = Order::query()
            ->where('order_status', '!=', 'cancelled')
            ->whereDoesntHave('payment')
            ->whereHas('orderDetails', fn ($q) => $q->where('item_id', $sellableItemId))
            ->exists();

        if (!$hasOpenPayLater) {
            return;
        }

        $reserved = $this->reservedStock();

        if ($reserved === []) {
            return;
        }

        $ids = array_keys($reserved);
        sort($ids);

        $items = InventoryItem::whereIn('inventory_item_id', $ids)
            ->orderBy('inventory_item_id')
            ->lockForUpdate()
            ->get()
            ->keyBy('inventory_item_id');

        foreach ($ids as $id) {
            $item = $items->get($id);
            $needed = BigDecimal::of($reserved[$id]);

            if (!$item || !$item->is_active) {
                $name = $item?->item_name ?? 'an ingredient';
                $this->fail($errorField, "Open unpaid Pay Later orders require {$name}, which is inactive.");
            }

            $onHand = BigDecimal::of($item->current_stock);
            if ($onHand->isLessThan($needed)) {
                $this->fail(
                    $errorField,
                    "Cannot apply change: open unpaid Pay Later orders require {$needed} of {$item->item_name}, but only {$onHand} is in stock."
                );
            }
        }
    }

    /** Ensure on-hand stock covers this order plus open Pay Later reservations. */
    private function ensureStockAvailable(array $deductions, ?int $excludeOrderId = null): void
    {
        if ($deductions === []) {
            return;
        }

        $required = [];

        foreach ($deductions as $deduction) {
            $id = (int) $deduction['inventory_item_id'];
            $required[$id] = BigDecimal::of($deduction['quantity'])->plus($required[$id] ?? '0');
        }

        ksort($required);
        $ids = array_keys($required);

        $items = InventoryItem::whereIn('inventory_item_id', $ids)
            ->orderBy('inventory_item_id')
            ->lockForUpdate()
            ->get()
            ->keyBy('inventory_item_id');

        $reserved = $this->reservedStock($ids, $excludeOrderId);

        foreach ($required as $id => $quantity) {
            $item = $items->get($id);

            if (!$item || !$item->is_active) {
                $name = $item?->item_name ?? 'a supply';
                $this->fail('items', "{$name} is currently inactive in inventory and cannot be sold.");
            }

            $onHand = BigDecimal::of($item->current_stock);
            $res = BigDecimal::of($reserved[$id] ?? '0');
            $available = $onHand->minus($res);

            if ($available->isLessThan($quantity)) {
                $message = $res->isPositive()
                    ? "Not enough {$item->item_name} in stock (only {$available} available after {$res} reserved for unpaid Pay Later orders). Add stock first."
                    : "Not enough {$item->item_name} in stock. Available: {$onHand}. Required: {$quantity}.";

                $this->fail('items', $message);
            }
        }
    }

    private function laundryGroup(string $name): array
    {
        foreach (self::LAUNDRY_PREFIXES as $prefix => $group) {
            if (str_starts_with($name, $prefix)) {
                return ['group' => $group, 'label' => substr($name, strlen($prefix))];
            }
        }

        return ['group' => 'drop_off', 'label' => $name];
    }

    /**
     * One order holds one laundry load: its main service must match
     * Drop Off or Self Service, and the load details must be valid.
     */
    private function checkLoad(Collection $lines, array $details): array
    {
        $mode = $details['service_mode'] ?? null;
        $weight = $details['load_weight'] ?? null;

        if (!$mode) {
            $this->fail('laundry', 'Complete the New Laundry form before placing the order.');
        }

        $grouped = $lines->groupBy(
            fn ($line) => $this->laundryGroup($line['item']->item_name)['group']
        );

        $other = $mode === 'drop_off' ? 'self_service' : 'drop_off';

        if ($grouped->has($other) || ($mode === 'drop_off' && $grouped->has('self_extra'))) {
            $this->fail('laundry', 'A laundry service does not match the chosen Drop Off or Self Service.');
        }

        $main = $grouped->get($mode, collect());

        if ($main->isEmpty()) {
            $this->fail('laundry', 'Choose at least one service type for the laundry load.');
        }

        $perLoadCount = (int) $main->filter(fn ($line) => (bool) $line['item']->counts_as_load)->sum('quantity');
        $anyMainLoads = (int) $main->max('quantity');

        if ($mode === 'self_service' && $weight !== null && $weight !== '') {
            $maxKgPerLoad = (float) AppSetting::getValue('laundry_max_kg_per_load', self::SELF_SERVICE_MAX_KG);
            $limitKg = $maxKgPerLoad > 0 ? $maxKgPerLoad : (float) self::SELF_SERVICE_MAX_KG;
            $maxSelfKg = BigDecimal::of((string) max(1, $perLoadCount, $anyMainLoads))->multipliedBy((string) $limitKg);

            if (BigDecimal::of((string) $weight)->isGreaterThan($maxSelfKg)) {
                $displayLimit = rtrim(rtrim(number_format($limitKg, 2, '.', ''), '0'), '.');
                $this->fail('laundry.load_weight', 'Self service is limited to ' . $displayLimit . ' kg per load.');
            }
        }

        $tag = null;
        $number = (int) ltrim((string) ($details['basket_tag'] ?? ''), '#');

        if ($number > 0) {
            $tag = '#' . str_pad((string) $number, 4, '0', STR_PAD_LEFT);

            if ($this->usedBasketTags()->contains($tag)) {
                $this->fail('laundry.basket_tag', "Basket tag {$tag} is still in use. Assign another one.");
            }
        }

        return [
            'service_mode' => $mode,
            'basket_tag' => $tag,
            'load_weight' => ($weight !== null && $weight !== '') ? (string) $weight : null,
        ];
    }

    /** Checks every cart line against the database and prices it. */
    private function buildLines(array $cart): Collection
    {
        $items = SellableItem::with(['menuItem', 'modifierGroups.options.ingredients.inventoryItem'])
            ->whereIn('item_id', array_column($cart, 'item_id'))
            ->get()
            ->keyBy('item_id');

        return collect($cart)->map(function (array $entry) use ($items) {
            $item = $items->get($entry['item_id']);

            if (
                !$item
                || !$item->is_active
                || ($item->item_type === 'cafe' && !$item->menuItem?->is_active)
            ) {
                $this->fail('items', 'A product in the cart is no longer available. Refresh the page.');
            }

            $chosen = array_unique(array_map('intval', $entry['modifiers']));
            $options = collect();

            foreach ($item->modifierGroups as $group) {
                $picked = $group->options->whereIn('modifier_option_id', $chosen);

                // A required group takes exactly one choice.
                if ($group->is_required && $group->options->isNotEmpty() && $picked->count() !== 1) {
                    $this->fail('items', "Choose one {$group->group_name} for {$item->item_name}.");
                }

                $options = $options->concat($picked);
            }

            if ($options->count() !== count($chosen)) {
                $this->fail('items', "An option for {$item->item_name} is not available. Refresh the page.");
            }

            $quantity = (int) $entry['quantity'];

            $unitTotal = $options->reduce(
                fn (BigDecimal $sum, $option) => $sum->plus((string) $option->additional_price),
                BigDecimal::of((string) $item->current_price)
            );

            return [
                'item' => $item,
                'quantity' => $quantity,
                'options' => $options->values(),
                'note' => trim($entry['note'] ?? ''),
                'total' => $unitTotal->multipliedBy($quantity),
            ];
        });
    }

    /**
     * Inventory used by one cart line, in base units, keyed by inventory item.
     * Café products use the active recipe; laundry uses service consumables.
     * Chosen add-ons add their own ingredients. "configured" is false when
     * the product itself has no recipe or consumables.
     */
    private function stockNeeds(array $line, bool $skipUnavailable = false): array
    {
        $item = $line['item'];

        if ($item->item_type === 'cafe') {
            $recipe = Recipe::with('ingredients.inventoryItem')
                ->where('item_id', $item->item_id)
                ->where('is_active', true)
                ->first();

            $ingredients = $recipe?->ingredients ?? collect();
        } else {
            $ingredients = ServiceConsumable::with('inventoryItem')
                ->where('item_id', $item->item_id)
                ->get();
        }

        $configured = $ingredients->isNotEmpty();

        foreach ($line['options'] as $option) {
            $ingredients = collect($ingredients)->concat($option->ingredients);
        }

        $needs = [];

        foreach ($ingredients as $ingredient) {
            $inv = $ingredient->inventoryItem;
            if ($skipUnavailable && (!$inv || !$inv->is_active)) {
                continue;
            }
            if (!$inv || !$inv->is_active) {
                $name = $inv?->item_name ?? 'an ingredient';
                $this->fail('inventory_item_id', "{$name} (used by {$item->item_name}) is inactive in inventory.");
            }

            $converted = $this->conversion->convertToBase(
                $inv,
                (int) $ingredient->unit_id,
                (string) BigDecimal::of((string) $ingredient->quantity_required)
                    ->multipliedBy($line['quantity'])
            );

            $id = (int) $ingredient->inventory_item_id;

            $needs[$id] = BigDecimal::of($converted['base_quantity'])
                ->plus($needs[$id] ?? '0');
        }

        return ['configured' => $configured, 'needs' => $needs];
    }

    /** The database has no per-item note column, so notes go on the order. */
    private function orderNotes(Collection $lines): ?string
    {
        $notes = $lines
            ->filter(fn ($line) => $line['note'] !== '')
            ->map(fn ($line) => $line['item']->item_name . ': ' . $line['note'])
            ->implode("\n");

        return $notes === '' ? null : $notes;
    }

    private function variantLabel(string $itemName, string $productName): string
    {
        $label = preg_replace(
            '/^[\s\-–—:|,()]+|[\s\-–—:|,()]+$/u',
            '',
            str_ireplace($productName, '', $itemName)
        );

        return $label === '' ? 'Regular' : $label;
    }

    private function money(BigDecimal $amount): string
    {
        return (string) $amount->toScale(2, RoundingMode::HalfUp);
    }

    private function fail(string $field, string $message): never
    {
        throw ValidationException::withMessages([$field => $message]);
    }
}
