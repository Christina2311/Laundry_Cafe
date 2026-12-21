<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Keeps the discount's name and percentage on the order itself, so the
 * discount log stays correct even if a discount is renamed or changed later.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->string('discount_name', 100)->nullable()->after('discount_id');
            $table->decimal('discount_percentage', 5, 2)->nullable()->after('discount_name');
        });

        // Fill in the orders that already used a discount.
        if (DB::getDriverName() === 'sqlite') {
            DB::table('orders')
                ->whereNotNull('discount_id')
                ->orderBy('order_id')
                ->each(function ($order) {
                    $discount = DB::table('discounts')->where('discount_id', $order->discount_id)->first();
                    if ($discount) {
                        DB::table('orders')->where('order_id', $order->order_id)->update([
                            'discount_name' => $discount->discount_name,
                            'discount_percentage' => $discount->discount_percentage,
                        ]);
                    }
                });
        } else {
            DB::table('orders')
                ->join('discounts', 'discounts.discount_id', '=', 'orders.discount_id')
                ->update([
                    'orders.discount_name' => DB::raw('discounts.discount_name'),
                    'orders.discount_percentage' => DB::raw('discounts.discount_percentage'),
                ]);
        }
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn(['discount_name', 'discount_percentage']);
        });
    }
};
