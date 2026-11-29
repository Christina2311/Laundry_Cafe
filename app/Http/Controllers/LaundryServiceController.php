<?php

namespace App\Http\Controllers;

use App\Models\SellableItem;
use App\Http\Requests\StoreLaundryServiceRequest;
use App\Http\Requests\UpdateLaundryServiceRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class LaundryServiceController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->validate([
            'search' => [
                'nullable',
                'string',
                'max:150',
            ],

            'status' => [
                'nullable',
                Rule::in(['active', 'inactive']),
            ],

            'service_type' => [
                'nullable',
                Rule::in(['load', 'piece', 'other']),
            ],
        ]);

        $query = SellableItem::where('item_type', 'laundry')
            ->withCount('serviceConsumables');

        if (!empty($filters['search'])) {
            $query->where(
                'item_name',
                'like',
                '%' . $filters['search'] . '%'
            );
        }

        if (($filters['status'] ?? null) === 'active') {
            $query->where('is_active', true);
        }

        if (($filters['status'] ?? null) === 'inactive') {
            $query->where('is_active', false);
        }

        if (($filters['service_type'] ?? null) === 'load') {
            $query->where('counts_as_load', true);
        }

        if (($filters['service_type'] ?? null) === 'piece') {
            $query->where('counts_as_piece', true);
        }

        if (($filters['service_type'] ?? null) === 'other') {
            $query->where('counts_as_load', false)
                ->where('counts_as_piece', false);
        }

        $services = $query
            ->orderBy('item_name')
            ->paginate(15)
            ->withQueryString();

        return view('inventory.laundry-services.index', [
            'services' => $services,
        ]);
    }

    public function create()
    {
        return view('inventory.laundry-services.create');
    }

    public function store(StoreLaundryServiceRequest $request)
    {
        $data = $request->validated();

        SellableItem::create([
            'menu_item_id' => null,
            'item_name' => $data['item_name'],
            'item_type' => 'laundry',
            'current_price' => $data['current_price'],
            'counts_as_load' => $data['counts_as_load'],
            'counts_as_piece' => $data['counts_as_piece'],
            'is_active' => true,
        ]);

        return redirect()
            ->route('inventory.laundry-services.index')
            ->with(
                'success',
                'Laundry service created successfully.'
            );
    }

    public function edit(SellableItem $laundry_service)
    {
        $this->ensureLaundryService($laundry_service);

        return view('inventory.laundry-services.edit', [
            'service' => $laundry_service,
        ]);
    }

    public function update(
        UpdateLaundryServiceRequest $request,
        SellableItem $laundry_service
    ) {
        $this->ensureLaundryService($laundry_service);

        $data = $request->validated();

        DB::transaction(function () use (
            $laundry_service,
            $data
        ) {
            $service = SellableItem::whereKey(
                $laundry_service->item_id
            )->lockForUpdate()->firstOrFail();

            $this->ensureLaundryService($service);

            $classificationChanged =
                $service->counts_as_load !==
                (bool) $data['counts_as_load']
                || $service->counts_as_piece !==
                (bool) $data['counts_as_piece'];

            if (
                $classificationChanged
                && $service->orderDetails()->exists()
            ) {
                throw ValidationException::withMessages([
                    'counts_as_load' =>
                    'Cannot change the classification of a service with existing orders.',
                ]);
            }

            $service->update([
                'item_name' => $data['item_name'],
                'current_price' => $data['current_price'],
                'counts_as_load' => $data['counts_as_load'],
                'counts_as_piece' => $data['counts_as_piece'],
            ]);
        });

        return redirect()
            ->route('inventory.laundry-services.index')
            ->with(
                'success',
                'Laundry service updated successfully.'
            );
    }

    public function updateStatus(
        Request $request,
        SellableItem $laundry_service
    ) {
        $this->ensureLaundryService($laundry_service);

        $validated = $request->validate([
            'is_active' => ['required', 'boolean'],
        ]);

        DB::transaction(function () use (
            $laundry_service,
            $validated
        ) {
            $service = SellableItem::whereKey(
                $laundry_service->item_id
            )->lockForUpdate()->firstOrFail();

            $this->ensureLaundryService($service);

            $service->is_active =
                (bool) $validated['is_active'];

            $service->save();
        });

        return redirect()
            ->route('inventory.laundry-services.index')
            ->with(
                'success',
                'Laundry service status updated successfully.'
            );
    }

    private function ensureLaundryService(
        SellableItem $service
    ): void {
        abort_unless(
            $service->item_type === 'laundry',
            404
        );
    }
}
