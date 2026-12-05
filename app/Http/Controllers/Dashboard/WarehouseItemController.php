<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\WarehouseItem;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class WarehouseItemController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q'));

        $items = WarehouseItem::query()
            ->withOnHand()
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($query) use ($search): void {
                    $query->where('name', 'like', "%{$search}%")
                        ->orWhere('category', 'like', "%{$search}%");
                });
            })
            ->orderBy('name')
            ->paginate(20)
            ->withQueryString();

        return view('dashboard.warehouse-items.index', [
            'items' => $items,
            'search' => $search,
        ]);
    }

    public function create(): View
    {
        return view('dashboard.warehouse-items.form', [
            'item' => new WarehouseItem,
            'isEdit' => false,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $item = WarehouseItem::query()->create($this->validated($request));

        return redirect()
            ->route('dashboard.warehouse-items.show', $item)
            ->with('status', __('warehouse.saved'));
    }

    public function show(WarehouseItem $warehouseItem): View
    {
        $warehouseItem->loadSum('receipts', 'quantity');
        $warehouseItem->loadSum('receiptReversals', 'quantity');
        $warehouseItem->loadSum('issues', 'quantity');
        $warehouseItem->loadSum('issueReversals', 'quantity');
        $warehouseItem->load([
            'receipts' => fn ($query) => $query->with('reversal')->latest('received_on')->latest('id'),
            'issues' => fn ($query) => $query->with('reversal')->latest('issued_on')->latest('id'),
        ]);

        return view('dashboard.warehouse-items.show', ['item' => $warehouseItem]);
    }

    public function edit(WarehouseItem $warehouseItem): View
    {
        return view('dashboard.warehouse-items.form', [
            'item' => $warehouseItem,
            'isEdit' => true,
        ]);
    }

    public function update(Request $request, WarehouseItem $warehouseItem): RedirectResponse
    {
        $warehouseItem->update($this->validated($request, $warehouseItem));

        return redirect()
            ->route('dashboard.warehouse-items.show', $warehouseItem)
            ->with('status', __('warehouse.saved'));
    }

    public function deactivate(WarehouseItem $warehouseItem): RedirectResponse
    {
        $warehouseItem->update(['deactivated_at' => now()]);

        return back()->with('status', __('warehouse.stopped'));
    }

    public function activate(WarehouseItem $warehouseItem): RedirectResponse
    {
        $warehouseItem->update(['deactivated_at' => null]);

        return back()->with('status', __('warehouse.resumed'));
    }

    /**
     * @return array{name: string, category: string, unit?: string}
     */
    private function validated(Request $request, ?WarehouseItem $item = null): array
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255', Rule::unique('warehouse_items', 'name')->ignore($item)],
            'category' => ['required', 'string', 'max:100'],
            'unit' => $item === null
                ? ['required', Rule::in(WarehouseItem::UNITS)]
                : ['missing'],
        ], [], [
            'name' => __('warehouse.field.name'),
            'category' => __('warehouse.field.category'),
            'unit' => __('warehouse.field.unit'),
        ]);

        if ($item !== null) {
            unset($validated['unit']);
        }

        return $validated;
    }
}
