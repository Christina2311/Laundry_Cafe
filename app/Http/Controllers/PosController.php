<?php

namespace App\Http\Controllers;

use App\Http\Requests\StorePosOrderRequest;
use App\Models\AppSetting;
use App\Services\PosService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Cache;
use Illuminate\View\View;
use Throwable;

class PosController extends Controller
{
    public function index(PosService $pos): View
    {
        return view('pos.index', [
            'products' => $pos->products(),
            'discounts' => $pos->discounts(),
            'usedTags' => $pos->usedBasketTags(),
            'maxLoadKg' => max(1, (float) AppSetting::getValue('laundry_max_kg_per_load', 8)),
        ]);
    }

    public function store(StorePosOrderRequest $request, PosService $pos): JsonResponse
    {
        $data = $request->validated();

        // Stops a double click or a retry from saving the same order twice.
        $key = 'pos-order:' . $request->user()->id . ':' . $data['token'];

        if (!Cache::add($key, true, now()->addHours(12))) {
            return response()->json([
                'message' => 'This order was already submitted. Ask the Owner to check the Sales Log in the Finance Report, then clear the cart.',
            ], 409);
        }

        try {
            $result = $pos->checkout($request->user(), $data);
        } catch (Throwable $e) {
            // Nothing was saved, so the cashier may try again.
            Cache::forget($key);

            throw $e;
        }

        return response()->json($result, 201);
    }
}
