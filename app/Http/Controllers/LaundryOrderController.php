<?php

namespace App\Http\Controllers;

use App\Http\Requests\CollectLaundryPaymentRequest;
use App\Http\Requests\UpdateLaundryStatusRequest;
use App\Models\LaundryOrder;
use App\Models\Order;
use App\Services\LaundryOrderService;
use App\Services\OrderActionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class LaundryOrderController extends Controller
{
    public function index(Request $request, LaundryOrderService $laundry): View
    {
        $search = $request->query('search');
        $view = $request->query('view');

        $filters = [
            'search' => is_string($search) ? $search : '',
            'view' => is_string($view) && array_key_exists($view, LaundryOrderService::VIEWS) ? $view : 'active',
        ];

        return view('laundry.index', [
            'orders' => $laundry->listing($filters),
            'summary' => $laundry->summary(),
            'views' => LaundryOrderService::VIEWS,
            'filters' => $filters,
        ]);
    }

    public function pay(CollectLaundryPaymentRequest $request, Order $order, LaundryOrderService $laundry): RedirectResponse
    {
        $result = $laundry->collectPayment($request->user(), $order, $request->validated());

        $peso = fn (string $amount) => '₱ ' . number_format((float) $amount, 2);

        $message = $result['method'] === 'cash'
            ? "Order #{$result['order_number']} paid {$peso($result['total'])}. Change {$peso($result['change'])}."
            : "Order #{$result['order_number']} paid {$peso($result['total'])} via GCash.";

        if ($result['untracked']) {
            $message .= ' Stock not deducted: no consumables set for ' . implode(', ', $result['untracked']) . '.';
        }

        return back()->with('success', $message);
    }

    public function updateStatus(UpdateLaundryStatusRequest $request, LaundryOrder $laundryOrder, LaundryOrderService $laundry): RedirectResponse
    {
        $status = $laundry->advance($request->user(), $laundryOrder, $request->validated('from'));

        $number = str_pad((string) $laundryOrder->order_id, 4, '0', STR_PAD_LEFT);

        return back()->with('success', "Order #{$number} is now " . LaundryOrderService::label($status) . '.');
    }

    public function cancel(Request $request, LaundryOrder $laundryOrder, OrderActionService $actions): RedirectResponse
    {
        $validated = $request->validate([
            'reason' => ['required', 'string', 'min:3', 'max:250'],
            'restore_stock' => ['nullable', 'boolean'],
        ], [
            'reason.required' => 'Enter a reason for cancelling this order.',
            'reason.min' => 'The reason must be at least 3 characters.',
        ]);

        $actions->cancelOrder(
            $request->user(),
            $laundryOrder->order()->firstOrFail(),
            $validated['reason'],
            (bool) ($validated['restore_stock'] ?? false)
        );

        $number = str_pad((string) $laundryOrder->order_id, 4, '0', STR_PAD_LEFT);

        return back()->with('success', "Order #{$number} was cancelled and its basket tag is now free.");
    }
}
