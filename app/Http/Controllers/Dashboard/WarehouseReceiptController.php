<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\WarehouseItem;
use App\Models\WarehouseReceipt;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class WarehouseReceiptController extends Controller
{
    public function index(): View
    {
        return view('dashboard.warehouse-receipts.index', [
            'receipts' => WarehouseReceipt::query()
                ->with(['item', 'reversal'])
                ->latest('received_on')
                ->latest('id')
                ->paginate(20),
        ]);
    }

    public function create(Request $request): View
    {
        $selected = $request->integer('item');

        return view('dashboard.warehouse-receipts.form', [
            'items' => WarehouseItem::query()->active()->orderBy('name')->get(),
            'selectedItem' => $selected > 0 ? $selected : null,
            'receipt' => null,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate($this->rules(), [], $this->attributes());

        $receipt = WarehouseReceipt::query()->create($validated);

        return redirect()
            ->route('dashboard.warehouse-receipts.show', $receipt)
            ->with('status', __('warehouse.receipt_saved'));
    }

    public function edit(WarehouseReceipt $warehouseReceipt): View
    {
        $warehouseReceipt->load('reversal');
        abort_if($warehouseReceipt->reversal !== null, 404);

        return view('dashboard.warehouse-receipts.form', [
            'items' => $this->editableItems($warehouseReceipt),
            'selectedItem' => $warehouseReceipt->warehouse_item_id,
            'receipt' => $warehouseReceipt,
        ]);
    }

    public function update(Request $request, WarehouseReceipt $warehouseReceipt): RedirectResponse
    {
        $validated = $request->validate($this->rules($warehouseReceipt), [], $this->attributes());

        DB::transaction(function () use ($validated, $warehouseReceipt): void {
            $receipt = WarehouseReceipt::query()->whereKey($warehouseReceipt->id)->lockForUpdate()->firstOrFail();

            if ($receipt->reversal()->exists()) {
                throw ValidationException::withMessages([
                    'quantity' => __('warehouse.already_reversed'),
                ]);
            }

            $quantity = round((float) $validated['quantity'], 3);
            $currentItemId = (int) $receipt->warehouse_item_id;
            $targetItemId = (int) $validated['warehouse_item_id'];
            $locked = WarehouseItem::query()
                ->whereKey([$currentItemId, $targetItemId])
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');
            $current = $locked->get($currentItemId);
            $target = $locked->get($targetItemId);

            if ($target === null || ($targetItemId !== $currentItemId && ! $target->isActive())) {
                throw ValidationException::withMessages([
                    'warehouse_item_id' => __('warehouse.item_unavailable'),
                ]);
            }

            $onHand = $current->freshOnHandAmount();
            $currentQuantity = round((float) $receipt->quantity, 3);

            if ($targetItemId === $currentItemId) {
                if (round($onHand - $currentQuantity + $quantity, 3) < 0) {
                    throw ValidationException::withMessages([
                        'quantity' => __('warehouse.receipt_quantity_short', [
                            'minimum' => WarehouseReceipt::formatQuantity($currentQuantity - $onHand),
                        ]),
                    ]);
                }
            } elseif (round($onHand - $currentQuantity, 3) < 0) {
                throw ValidationException::withMessages([
                    'warehouse_item_id' => __('warehouse.receipt_move_blocked'),
                ]);
            }

            $receipt->update([
                'warehouse_item_id' => $targetItemId,
                'quantity' => $quantity,
                'received_on' => $validated['received_on'],
                'supplier' => $validated['supplier'],
                'notes' => $validated['notes'] ?? null,
                'received_by' => $validated['received_by'],
            ]);
        });

        return redirect()
            ->route('dashboard.warehouse-receipts.show', $warehouseReceipt)
            ->with('status', __('warehouse.receipt_updated'));
    }

    public function show(WarehouseReceipt $warehouseReceipt): View
    {
        $warehouseReceipt->load(['item', 'reversal']);

        return view('dashboard.warehouse-receipts.show', ['receipt' => $warehouseReceipt]);
    }

    /**
     * @return Collection<int, WarehouseItem>
     */
    private function editableItems(WarehouseReceipt $receipt): Collection
    {
        return WarehouseItem::query()
            ->where(function ($query) use ($receipt): void {
                $query->active()->orWhereKey($receipt->warehouse_item_id);
            })
            ->orderBy('name')
            ->get();
    }

    /**
     * @return array<string, mixed>
     */
    private function rules(?WarehouseReceipt $receipt = null): array
    {
        return [
            'warehouse_item_id' => [
                'required',
                'integer',
                Rule::exists('warehouse_items', 'id')->where(function ($query) use ($receipt): void {
                    $query->whereNull('deactivated_at');

                    if ($receipt !== null) {
                        $query->orWhere('id', $receipt->warehouse_item_id);
                    }
                }),
            ],
            'quantity' => ['required', 'numeric', 'gt:0', 'max:9999999.999'],
            'received_on' => ['required', 'date', 'before_or_equal:today'],
            'supplier' => ['required', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'received_by' => ['required', 'string', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    private function attributes(): array
    {
        return [
            'warehouse_item_id' => __('warehouse.field.item'),
            'quantity' => __('warehouse.field.quantity'),
            'received_on' => __('warehouse.field.received_on'),
            'supplier' => __('warehouse.field.supplier'),
            'notes' => __('warehouse.field.notes'),
            'received_by' => __('warehouse.field.received_by'),
        ];
    }
}
