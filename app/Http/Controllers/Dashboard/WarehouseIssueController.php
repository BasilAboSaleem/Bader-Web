<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\WarehouseIssue;
use App\Models\WarehouseItem;
use App\Models\WarehouseReceipt;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class WarehouseIssueController extends Controller
{
    public function index(): View
    {
        return view('dashboard.warehouse-issues.index', [
            'issues' => WarehouseIssue::query()
                ->with('item')
                ->latest('issued_on')
                ->latest('id')
                ->paginate(20),
        ]);
    }

    public function create(Request $request): View
    {
        $selected = $request->integer('item');

        return view('dashboard.warehouse-issues.form', [
            'items' => WarehouseItem::query()
                ->active()
                ->withOnHand()
                ->orderBy('name')
                ->get()
                ->filter(fn (WarehouseItem $item): bool => $this->available($item) > 0)
                ->values(),
            'selectedItem' => $selected > 0 ? $selected : null,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'warehouse_item_id' => [
                'required',
                'integer',
                Rule::exists('warehouse_items', 'id')->whereNull('deactivated_at'),
            ],
            'quantity' => ['required', 'numeric', 'gt:0', 'max:9999999.999'],
            'issued_on' => ['required', 'date', 'before_or_equal:today'],
            'recipient' => ['required', 'string', 'max:255'],
            'manager_name' => ['required', 'string', 'max:255'],
            'manager_phone' => ['required', 'string', 'max:30'],
            'beneficiaries_count' => ['required', 'integer', 'min:0', 'max:1000000'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'roster' => ['nullable', 'file', 'mimes:xlsx,xls,csv', 'max:5120'],
        ], [], [
            'warehouse_item_id' => __('warehouse.field.item'),
            'quantity' => __('warehouse.field.quantity'),
            'issued_on' => __('warehouse.field.issued_on'),
            'recipient' => __('warehouse.field.recipient'),
            'manager_name' => __('warehouse.field.manager_name'),
            'manager_phone' => __('warehouse.field.manager_phone'),
            'beneficiaries_count' => __('warehouse.field.beneficiaries_count'),
            'notes' => __('warehouse.field.notes'),
            'roster' => __('warehouse.field.roster'),
        ]);

        $roster = $request->file('roster');
        $path = $roster?->store('warehouse-issues', 'local');

        try {
            $issue = DB::transaction(function () use ($validated, $path, $roster): WarehouseIssue {
                $item = WarehouseItem::query()->whereKey($validated['warehouse_item_id'])->lockForUpdate()->first();

                if ($item === null || ! $item->isActive()) {
                    throw ValidationException::withMessages([
                        'warehouse_item_id' => __('warehouse.item_unavailable'),
                    ]);
                }

                $available = $item->freshOnHandAmount();
                $quantity = round((float) $validated['quantity'], 3);

                if ($quantity > $available) {
                    throw ValidationException::withMessages([
                        'quantity' => __('warehouse.quantity_exceeds', ['available' => WarehouseReceipt::formatQuantity($available)]),
                    ]);
                }

                return WarehouseIssue::query()->create([
                    'warehouse_item_id' => $item->id,
                    'quantity' => $quantity,
                    'issued_on' => $validated['issued_on'],
                    'recipient' => $validated['recipient'],
                    'manager_name' => $validated['manager_name'],
                    'manager_phone' => $validated['manager_phone'],
                    'beneficiaries_count' => $validated['beneficiaries_count'],
                    'notes' => $validated['notes'] ?? null,
                    'roster_path' => $path,
                    'roster_name' => $roster === null ? null : basename(str_replace('\\', '/', $roster->getClientOriginalName())),
                ]);
            });
        } catch (ValidationException $exception) {
            if (is_string($path)) {
                Storage::disk('local')->delete($path);
            }

            throw $exception;
        }

        return redirect()
            ->route('dashboard.warehouse-issues.show', $issue)
            ->with('status', __('warehouse.issue_saved'));
    }

    public function show(WarehouseIssue $warehouseIssue): View
    {
        $warehouseIssue->load(['item', 'reversal']);

        return view('dashboard.warehouse-issues.show', ['issue' => $warehouseIssue]);
    }

    public function roster(WarehouseIssue $warehouseIssue): StreamedResponse
    {
        abort_unless(
            filled($warehouseIssue->roster_path) && Storage::disk('local')->exists($warehouseIssue->roster_path),
            404,
        );

        return Storage::disk('local')->download($warehouseIssue->roster_path, $warehouseIssue->roster_name ?: 'roster.xlsx');
    }

    private function available(WarehouseItem $item): float
    {
        return $item->onHandAmount();
    }
}
