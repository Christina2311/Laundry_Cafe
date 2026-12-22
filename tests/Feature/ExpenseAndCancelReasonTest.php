<?php

use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\LaundryOrder;
use App\Models\Order;
use App\Services\FinanceService;

function testExpense(\App\Models\User $owner): Expense
{
    return Expense::create([
        'expense_category_id' => ExpenseCategory::firstOrCreate(['category_name' => 'Test Utilities'])->expense_category_id,
        'recorded_by' => $owner->id, 'expense_description' => 'Watter bill', 'amount' => 5000, 'expense_date' => now(),
    ]);
}

function expenseInput(Expense $expense, array $changes = []): array
{
    return $changes + [
        'expense_category_id' => $expense->expense_category_id,
        'expense_description' => 'Water bill',
        'amount' => '500.00',
        'expense_date' => now()->format('Y-m-d\TH:i'),
    ];
}

function unpaidLaundry(\App\Models\User $user): LaundryOrder
{
    return LaundryOrder::create([
        'order_id' => Order::create([
            'processed_by' => $user->id, 'order_datetime' => now(), 'order_status' => 'pending',
            'subtotal' => 100, 'discount_amount' => 0, 'total_amount' => 100,
        ])->order_id,
        'customer_name' => 'Test Customer', 'basket_tag' => '#0007', 'service_mode' => 'drop_off', 'laundry_status' => 'pending',
    ]);
}

test('the owner can correct an expense and the totals follow', function () {
    $owner = makeUser('Owner');
    $expense = testExpense($owner);

    $this->actingAs($owner)->from('/finance?year=' . now()->year)
        ->put(route('finance.expenses.update', $expense), expenseInput($expense))
        ->assertSessionHas('success')
        ->assertRedirect('/finance?year=' . now()->year . '#expenses-report');

    expect($expense->fresh()->expense_description)->toBe('Water bill')
        ->and(app(FinanceService::class)->snapshot([])['expenses'])->toBe(500.0);
});

test('the owner can delete an expense', function () {
    $owner = makeUser('Owner');
    $expense = testExpense($owner);

    $this->actingAs($owner)->delete(route('finance.expenses.destroy', $expense))->assertSessionHas('success');

    expect(Expense::count())->toBe(0)
        ->and(app(FinanceService::class)->snapshot([])['expenses'])->toBe(0.0);
});

test('staff cannot edit or delete an expense', function () {
    $expense = testExpense(makeUser('Owner'));

    $this->actingAs(makeUser('Staff'));
    $this->put(route('finance.expenses.update', $expense), expenseInput($expense))->assertForbidden();
    $this->delete(route('finance.expenses.destroy', $expense))->assertForbidden();

    expect((float) $expense->fresh()->amount)->toBe(5000.0);
});

test('an expense cannot be dated in the future', function () {
    $owner = makeUser('Owner');
    $expense = testExpense($owner);
    $future = expenseInput($expense, ['expense_date' => now()->addDay()->format('Y-m-d\TH:i')]);

    $this->actingAs($owner);
    $this->post(route('finance.expenses.store'), $future)->assertSessionHasErrorsIn('expense', 'expense_date');
    $this->put(route('finance.expenses.update', $expense), $future)->assertSessionHasErrorsIn('expense', 'expense_date');

    // Any time today is fine.
    $this->post(route('finance.expenses.store'), expenseInput($expense, ['expense_date' => now()->endOfDay()->format('Y-m-d\TH:i')]))
        ->assertSessionHas('success');
});

test('staff must give a reason to cancel an unpaid laundry order', function (mixed $reason) {
    $staff = makeUser('Staff');
    $laundry = unpaidLaundry($staff);

    $this->actingAs($staff)->patch(route('laundry.cancel', $laundry), ['reason' => $reason])->assertSessionHasErrors('reason');

    expect($laundry->fresh()->laundry_status)->toBe('pending');
})->with([null, '', '    ', 'x']);

test('the cancel reason is saved and the owner can see it', function () {
    $staff = makeUser('Staff');
    $laundry = unpaidLaundry($staff);

    $this->actingAs($staff)->patch(route('laundry.cancel', $laundry), ['reason' => 'Customer backed out'])->assertSessionHas('success');

    expect($laundry->statusHistories()->latest('changed_at')->first()->remarks)->toBe('Cancelled: Customer backed out');

    $this->actingAs(makeUser('Owner'))->get('/finance')->assertOk()->assertSee('Customer backed out');
});

test('the owner must give a reason to cancel an order from the finance report', function () {
    $owner = makeUser('Owner');
    $order = unpaidLaundry($owner)->order;

    $this->actingAs($owner)->patch(route('finance.orders.cancel', $order), [])->assertSessionHasErrorsIn('orderAction', 'reason');

    expect($order->fresh()->order_status)->toBe('pending');
});

test('the finance page shows what went wrong in its popups', function () {
    $owner = makeUser('Owner');
    $expense = testExpense($owner);
    $order = unpaidLaundry($owner)->order;

    $this->actingAs($owner)->from('/finance')->followingRedirects();
    $this->put(route('finance.expenses.update', $expense), expenseInput($expense, ['expense_date' => '2099-01-01T08:00', '_expense_id' => $expense->expense_id]))
        ->assertOk()->assertSee('The expense date cannot be in the future.');
    $this->from('/finance')->followingRedirects()->patch(route('finance.orders.cancel', $order), [])
        ->assertOk()->assertSee('Enter a reason for cancelling this order.');
    $this->get('/finance?from=2026-12-10&to=2026-12-01')->assertOk()->assertSee('must be the same as or later than');
});
