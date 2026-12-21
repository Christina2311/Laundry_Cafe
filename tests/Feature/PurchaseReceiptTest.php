<?php

use App\Models\MenuItem;
use App\Models\ModifierGroup;
use App\Models\Purchase;
use App\Models\SellableItem;

function purchaseWithReceipt(int $userId, ?string $receipt): Purchase
{
    return Purchase::create([
        'recorded_by' => $userId,
        'source_type' => 'store',
        'source_name' => 'Public Market',
        'receipt_number' => $receipt,
        'purchase_date' => now(),
        'purchase_status' => 'pending',
        'total_amount' => 100,
    ]);
}

test('a purchase can be found and opened by its receipt number', function () {
    $owner = makeUser('Owner');
    $purchase = purchaseWithReceipt($owner->id, 'OR-10234');
    purchaseWithReceipt($owner->id, 'OR-55555');

    $this->actingAs($owner)->get('/purchases?search=10234')
        ->assertOk()
        ->assertSee('OR-10234')
        ->assertDontSee('OR-55555');

    $this->actingAs($owner)->get(route('purchases.show', $purchase))
        ->assertOk()
        ->assertSee('OR-10234');
});

test('a receipt number cannot be longer than 50 characters', function () {
    $this->actingAs(makeUser('Owner'))
        ->post('/purchases', ['receipt_number' => str_repeat('9', 51)])
        ->assertSessionHasErrors('receipt_number');
});

test('the edit page of a modifier option opens', function () {
    $menuItem = MenuItem::create(['menu_item_name' => 'Latte', 'category' => 'Coffee', 'is_active' => true]);
    $product = SellableItem::create([
        'menu_item_id' => $menuItem->getKey(),
        'item_name' => 'Latte Hot',
        'item_type' => 'cafe',
        'current_price' => 90,
        'is_active' => true,
    ]);
    $group = ModifierGroup::create(['item_id' => $product->getKey(), 'group_name' => 'Milk']);
    $option = $group->options()->create(['option_name' => 'Oat Milk', 'additional_price' => 30]);

    $this->actingAs(makeUser('Owner'))
        ->get(route('inventory.modifier-groups.options.edit', [$group, $option]))
        ->assertOk()
        ->assertSee('Oat Milk');
});
