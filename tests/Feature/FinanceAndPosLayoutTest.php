<?php

use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\LaundryOrder;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Refund;
use App\Models\Role;
use App\Models\SellableItem;
use App\Models\User;
use App\Services\DashboardRange;
use App\Services\FinanceService;

function accountWithRole(string $roleName): User
{
    $user = User::factory()->create();
    $user->role_id = Role::firstOrCreate(['role_name' => $roleName])->role_id;
    $user->is_active = true;
    $user->save();

    return $user->fresh();
}

function paidOrder(User $user, array $lines, float $discount = 0, string $method = 'cash', string $status = 'completed'): Payment
{
    $subtotal = array_sum(array_map(fn ($line) => $line[2], $lines));

    $order = Order::create([
        'processed_by' => $user->id,
        'order_type' => 'dine_in',
        'order_datetime' => now(),
        'order_status' => $status,
        'subtotal' => $subtotal,
        'discount_amount' => $discount,
        'total_amount' => $subtotal - $discount,
    ]);

    foreach ($lines as [$name, $type, $amount]) {
        $item = SellableItem::firstOrCreate(
            ['item_name' => $name],
            ['item_type' => $type, 'current_price' => $amount, 'is_active' => true],
        );
        $order->orderDetails()->create([
            'item_id' => $item->item_id, 'quantity' => 1, 'unit_price' => $amount, 'line_total' => $amount,
        ]);
    }

    return Payment::create([
        'order_id' => $order->order_id,
        'payment_method' => $method,
        'amount_paid' => $subtotal - $discount,
        'payment_status' => 'verified',
        'payment_date' => now(),
    ]);
}

beforeEach(function () {
    $this->owner = accountWithRole('Owner');

    paidOrder($this->owner, [['Test Latte', 'cafe', 200]], 40);
    $mixed = paidOrder($this->owner, [['Test Latte', 'cafe', 200], ['Test Wash', 'laundry', 100]], 0, 'gcash');
    paidOrder($this->owner, [['Test Cancelled', 'cafe', 999]], 0, 'cash', 'cancelled');

    Refund::create([
        'payment_id' => $mixed->payment_id, 'processed_by' => $this->owner->id,
        'refund_amount' => 50, 'refund_reason' => 'Test', 'refund_date' => now(),
    ]);
    Expense::create([
        'expense_category_id' => ExpenseCategory::create(['category_name' => 'Test Rent'])->expense_category_id,
        'recorded_by' => $this->owner->id, 'expense_description' => 'Test', 'amount' => 60, 'expense_date' => now(),
    ]);
});

test('the revenue breakdown adds up to the total revenue', function () {
    $finance = app(FinanceService::class);
    $summary = $finance->summary([]);
    $parts = $finance->revenueBreakdown([], $summary);

    expect($parts)->toMatchArray(['cafe' => 400.0, 'laundry' => 100.0, 'discounts' => 40.0, 'refunds' => 50.0, 'total' => 410.0])
        ->and($parts['cafe'] + $parts['laundry'] - $parts['discounts'] - $parts['refunds'])->toBe($summary['revenue'])
        ->and($summary['cash'] + $summary['gcash'])->toBe($summary['revenue'])
        ->and((float) $finance->expensesByCategory([])->sum('total'))->toBe(60.0);
});

test('the dashboard snapshot matches the finance report', function () {
    $this->actingAs($this->owner)->get('/dashboard?range=month')
        ->assertOk()
        ->assertViewHas('finance', fn ($finance) => $finance['revenue'] === 410.0 && $finance['net'] === 350.0)
        ->assertSee('Finance Snapshot')
        ->assertSee('Best Sellers')
        ->assertDontSee('Daily Sales Log');
});

test('every part of the dashboard follows the chosen date range', function (string $range, float $revenue) {
    $this->travelTo('2026-12-22 15:00:00');
    Payment::query()->update(['payment_date' => now()]);
    Refund::query()->update(['refund_date' => now()]);

    // One older sale of 100 per range: 3 days, 15 days, 5 months and 2 years ago.
    foreach (['2026-12-19', '2026-12-07', '2026-07-10', '2024-05-02'] as $date) {
        paidOrder($this->owner, [['Test Latte', 'cafe', 100]])->update(['payment_date' => $date . ' 10:00:00']);
    }

    $this->actingAs($this->owner)->get('/dashboard?range=' . $range)
        ->assertOk()
        ->assertViewHas('finance', fn ($finance) => $finance['revenue'] === $revenue)
        ->assertViewHas('summary', fn ($summary) => $summary['revenue'] === $revenue)
        ->assertViewHas('revenueTrend', fn ($trend) => array_sum(array_column($trend['bars'], 'revenue')) == $revenue)
        ->assertViewHas('channelSplit', fn ($split) => $split['total'] === $revenue + 90) // before discount and refund
        ->assertViewHas('topProducts', fn ($top) => $top['total_revenue'] === $revenue + 90);
})->with([
    'today' => ['today', 410.0],
    '7 days' => ['week', 510.0],
    'this month' => ['month', 610.0],
    'this year' => ['year', 710.0],
    'all time' => ['all', 810.0],
    'an unknown range shows today' => ['nope', 410.0],
]);

test('the dashboard compares with the same days before', function () {
    $this->travelTo('2026-03-31 12:00:00');

    expect(DashboardRange::from('month')->previousFilters())->toBe(['from' => '2026-02-01', 'to' => '2026-02-28'])
        ->and(DashboardRange::from('week')->previousFilters())->toBe(['from' => '2026-03-18', 'to' => '2026-03-24'])
        ->and(DashboardRange::from('year')->previousFilters())->toBe(['from' => '2025-01-01', 'to' => '2025-03-31'])
        ->and(DashboardRange::from('all')->previousFilters())->toBeNull();
});

test('the sales log on the page and in the PDF has no item names', function (string $url) {
    $this->actingAs($this->owner)->get($url)
        ->assertOk()
        ->assertSee('Sales Log')
        ->assertSee('Café + Laundry')
        ->assertDontSee('Test Latte')
        ->assertDontSee('Test Wash');
})->with(['/finance', '/finance/print']);

test('the point of sale has no sidebar and only limited links', function () {
    $this->actingAs($this->owner)->get('/pos')
        ->assertOk()
        ->assertDontSee('jlc-sidebar"', false)
        ->assertSee(route('dashboard'))
        ->assertSee(route('laundry.index'))
        ->assertDontSee(route('finance.index'))
        ->assertDontSee('jlc-btn-laundry')
        ->assertSee('confirm-logout');

    $this->actingAs(accountWithRole('Staff'))->get('/pos')
        ->assertOk()
        ->assertDontSee(route('dashboard'))
        ->assertSee(route('laundry.index'));

    $this->actingAs($this->owner)->get('/laundry')->assertSee('jlc-sidebar"', false);
});

test('laundry orders open from the order number and are cancelled inside their details', function () {
    $laundry = LaundryOrder::create([
        'order_id' => Order::create([
            'processed_by' => $this->owner->id, 'order_type' => 'dine_in', 'order_datetime' => now(),
            'order_status' => 'pending', 'subtotal' => 100, 'discount_amount' => 0, 'total_amount' => 100,
        ])->order_id,
        'customer_name' => 'Test Customer', 'basket_tag' => 'T-1', 'service_mode' => 'drop_off', 'laundry_status' => 'pending',
    ]);

    $modal = 'cancel-' . $laundry->laundry_order_id;
    $page = fn () => $this->actingAs($this->owner)->get('/laundry?view=all')->assertOk();

    $page()->assertSee('jlc-order-id-btn', false)
        ->assertSee($modal, false)
        ->assertDontSee('jlc-row-action is-ghost', false);

    $this->patch(route('laundry.cancel', $laundry), ['reason' => 'Mistake'])->assertSessionHas('success');

    expect($laundry->fresh()->laundry_status)->toBe('cancelled');
    $page()->assertDontSee($modal, false);
});

test('money cards use the peso sign and the finance tabs have no counts', function ($url) {
    $this->actingAs($this->owner)->get($url)->assertOk()
        ->assertSee('M7 21V3h6a5 5 0 0 1 0 10H7', false)
        ->assertDontSee('3.5 3.5 0 0 0 0 7h5', false)
        ->assertDontSee('jlc-tab-count', false);
})->with(['/dashboard', '/finance', '/purchases']);

test('every list has the same pager, even with one page', function ($url) {
    $this->actingAs($this->owner)->get($url)->assertOk()
        ->assertSee('jlc-pager-controls', false)
        ->assertDontSee('jlc-tab-count', false);
})->with([
    '/laundry', '/users', '/purchases', '/purchases/suppliers', '/inventory/items', '/inventory/low-stock',
    '/inventory/movements', '/inventory/categories', '/inventory/units', '/inventory/conversions', '/inventory/menu-items',
    '/inventory/sellable-items', '/inventory/recipes', '/inventory/modifier-groups', '/inventory/laundry-services',
]);
