<?php

namespace App\Services;

use App\Models\LaundryOrder;
use App\Models\LaundryStatusHistory;
use App\Models\Order;
use App\Models\Payment;
use App\Models\User;
use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * The Laundry page: listing laundry orders, collecting payment for orders
 * saved with Pay Later, and moving an order through its steps.
 *
 * A laundry order is "unpaid" when it has no payment row yet. Reports only
 * count a sale once its verified payment exists, so an unpaid order is not
 * income until payment is collected here.
 */
class LaundryOrderService
{
    public const ROWS = 10;

    public function __construct(private PosService $pos)
    {
    }

    /**
     * The steps staff work with: three buttons only (Collect Payment, Ready for
     * Pickup, Claimed). The washing, drying and folding statuses stay in the
     * database for older orders but are no longer steps.
     */
    private const DROP_OFF_STEPS = ['pending', 'ready_for_pickup', 'claimed'];

    /** Older orders left in these statuses go straight to Ready for Pickup (self service: Claimed). */
    private const LEGACY_STEPS = ['washing', 'drying', 'folding'];

    /** A self service customer does the washing, so there is nothing to track in between. */
    private const SELF_SERVICE_STEPS = ['pending', 'claimed'];

    public const STATUS_LABELS = [
        'pending' => 'Pending',
        'washing' => 'Washing',
        'drying' => 'Drying',
        'folding' => 'Folding',
        'ready_for_pickup' => 'Ready for Pickup',
        'claimed' => 'Claimed',
        'cancelled' => 'Cancelled',
    ];

    public const VIEWS = [
        'active' => 'Active',
        'ready' => 'Ready for Pickup',
        'unpaid' => 'Unpaid',
        'claimed' => 'Claimed',
        'all' => 'All',
    ];

    public static function label(string $status): string
    {
        return self::STATUS_LABELS[$status] ?? ucfirst(str_replace('_', ' ', $status));
    }

    public static function shortServiceName(string $name): string
    {
        return preg_replace('/^(Full Service|Self Service|Self Add On|Add On)\s*-\s*/i', '', $name) ?? $name;
    }

    /** The step after the current one, or null when there is none. */
    public static function next(LaundryOrder $laundry): ?string
    {
        $steps = $laundry->service_mode === 'self_service'
            ? self::SELF_SERVICE_STEPS
            : self::DROP_OFF_STEPS;

        if (in_array($laundry->laundry_status, self::LEGACY_STEPS, true)) {
            return $laundry->service_mode === 'self_service' ? 'claimed' : 'ready_for_pickup';
        }

        $index = array_search($laundry->laundry_status, $steps, true);

        return $index === false ? null : ($steps[$index + 1] ?? null);
    }

    public static function isPaid(Order $order): bool
    {
        return $order->payment?->payment_status === 'verified';
    }

    /** Saved with Pay Later and still waiting for payment. */
    public static function isUnpaid(Order $order): bool
    {
        return $order->order_status !== 'cancelled' && $order->payment === null;
    }

    public function listing(array $filters): LengthAwarePaginator
    {
        $query = LaundryOrder::query()->with([
            'order.payment.verifiedBy',
            'order.discount',
            'order.processedBy',
            'order.orderDetails.sellableItem',
            'statusHistories.changedBy',
        ]);

        $term = trim((string) ($filters['search'] ?? ''));

        if ($term !== '') {
            $query->where(function ($q) use ($term) {
                $q->where('customer_name', 'like', "%{$term}%")
                    ->orWhere('basket_tag', 'like', "%{$term}%");

                // "#0026" or "26" finds order number 0026.
                $number = ltrim(preg_replace('/\D/', '', $term), '0');

                if ($number !== '' && strlen($number) <= 9) {
                    $q->orWhere('order_id', (int) $number);
                }
            });
        }

        match ($filters['view'] ?? 'active') {
            'ready' => $query->where('laundry_status', 'ready_for_pickup'),
            'unpaid' => $query->whereHas(
                'order',
                fn ($order) => $order->where('order_status', '!=', 'cancelled')->whereDoesntHave('payment')
            ),
            'claimed' => $query->where('laundry_status', 'claimed'),
            'all' => null,
            default => $query->whereNotIn('laundry_status', ['claimed', 'cancelled']),
        };

        return $query
            ->orderByDesc('laundry_order_id')
            ->paginate(self::ROWS)
            ->withQueryString();
    }

    /** Numbers for the summary cards. */
    public function summary(): array
    {
        $unpaid = Order::query()
            ->whereHas('laundryOrder')
            ->where('order_status', '!=', 'cancelled')
            ->whereDoesntHave('payment');

        return [
            'unpaid_count' => (clone $unpaid)->count(),
            'unpaid_total' => (float) (clone $unpaid)->sum('total_amount'),
            'in_progress' => LaundryOrder::whereIn('laundry_status', ['pending', 'washing', 'drying', 'folding'])->count(),
            'ready' => LaundryOrder::where('laundry_status', 'ready_for_pickup')->count(),
            'active_count' => LaundryOrder::whereNotIn('laundry_status', ['claimed', 'cancelled'])->count(),
        ];
    }

    /**
     * Records the payment of an unpaid laundry order. The row is locked so a
     * double click or two cashiers cannot collect the same order twice.
     */
    public function collectPayment(User $user, Order $order, array $data): array
    {
        return DB::transaction(function () use ($user, $order, $data) {
            $locked = Order::query()->whereKey($order->getKey())->lockForUpdate()->first();

            if (!$locked || !$locked->laundryOrder()->exists()) {
                $this->fail('payment', 'That is not a laundry order.');
            }

            if ($locked->order_status === 'cancelled') {
                $this->fail('payment', 'This order was cancelled.');
            }

            if ($locked->payment()->exists() || $locked->order_status !== 'pending') {
                $this->fail('payment', 'This order is already paid. Refresh the page.');
            }

            $total = BigDecimal::of((string) $locked->total_amount);
            $isCash = $data['payment_method'] === 'cash';
            $received = $isCash ? BigDecimal::of((string) $data['amount_received']) : $total;

            if ($received->isLessThan($total)) {
                $this->fail('amount_received', 'The amount received is less than the total.');
            }

            $now = now();

            Payment::create([
                'order_id' => $locked->order_id,
                'payment_method' => $data['payment_method'],
                'reference_number' => $isCash ? null : $data['gcash_reference'],
                'amount_paid' => $this->money($total),
                'payment_status' => 'verified',
                'verified_by' => $user->id,
                'payment_date' => $now,
                'verification_date' => $now,
            ]);

            $locked->update(['order_status' => 'completed']);

            // Self service has no steps to follow, so paying closes the order.
            $laundry = $locked->laundryOrder;

            if ($laundry->service_mode === 'self_service' && !in_array($laundry->laundry_status, ['claimed', 'cancelled'], true)) {
                LaundryStatusHistory::create([
                    'laundry_order_id' => $laundry->laundry_order_id,
                    'changed_by' => $user->id,
                    'previous_status' => $laundry->laundry_status,
                    'new_status' => 'claimed',
                    'changed_at' => $now,
                    'remarks' => 'Self service paid on the Laundry page',
                ]);

                $laundry->update(['laundry_status' => 'claimed']);
            }

            // Inventory only deducts stock for a completed, paid order, so a Pay Later
            // order's supplies are taken out now. If stock is short, the whole payment
            // is rolled back and the cashier sees the reason.
            $untracked = $this->pos->deductLaundryStock($user, $locked);

            return [
                'order_number' => str_pad((string) $locked->order_id, 4, '0', STR_PAD_LEFT),
                'total' => $this->money($total),
                'change' => $this->money($received->minus($total)),
                'method' => $data['payment_method'],
                'untracked' => $untracked,
            ];
        });
    }

    /**
     * Moves an order one step forward. "$from" is the status the cashier saw,
     * so a double click or a stale page cannot skip a step.
     */
    public function advance(User $user, LaundryOrder $laundry, string $from): string
    {
        return DB::transaction(function () use ($user, $laundry, $from) {
            $locked = LaundryOrder::query()
                ->with('order.payment')
                ->whereKey($laundry->getKey())
                ->lockForUpdate()
                ->first();

            if (!$locked) {
                $this->fail('status', 'That laundry order no longer exists.');
            }

            if ($locked->laundry_status !== $from) {
                $this->fail('status', 'This laundry order was already updated. Refresh the page.');
            }

            $next = self::next($locked);

            if ($next === null) {
                $this->fail('status', 'This laundry order has no further steps.');
            }

            if ($next === 'claimed' && !self::isPaid($locked->order)) {
                $this->fail('payment', 'Collect payment before marking this laundry as claimed.');
            }

            $locked->update(['laundry_status' => $next]);

            LaundryStatusHistory::create([
                'laundry_order_id' => $locked->laundry_order_id,
                'changed_by' => $user->id,
                'previous_status' => $from,
                'new_status' => $next,
                'changed_at' => now(),
                'remarks' => 'Updated from the Laundry page',
            ]);

            return $next;
        });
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
